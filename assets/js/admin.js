'use strict';

const SEARCH_DEBOUNCE_MS = 300;
const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

function initConfirmForms() {
  document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.dataset.confirm)) {
      event.preventDefault();
    }
  });
}

function buildRoomRow(template, room, imageBase) {
  const fragment = template.content.cloneNode(true);
  const image = fragment.querySelector('img');
  if (room.image) {
    image.src = `${imageBase}${encodeURIComponent(room.image)}`;
    image.alt = room.name;
    image.hidden = false;
  }
  fragment.querySelector('[data-field="name"]').textContent = room.name;
  fragment.querySelector('[data-field="slug"]').textContent = room.slug;
  fragment.querySelector('[data-field="type"]').textContent =
      room.room_type_name;
  fragment.querySelector('[data-field="capacity"]').textContent =
      String(room.capacity);

  const status = fragment.querySelector('[data-field="status"]');
  status.textContent = room.is_active ? 'Activa' : 'Inactiva';
  status.classList.add(room.is_active ? 'is-active' : 'is-inactive');

  fragment.querySelector('[data-field="edit"]').href =
      `room-form.php?id=${room.id}`;
  const deleteForm = fragment.querySelector('[data-field="delete-form"]');
  deleteForm.querySelector('input[name="id"]').value = String(room.id);
  deleteForm.dataset.confirm = `¿Eliminar la habitación ${room.name}? `
    + 'Esta acción no se puede deshacer.';
  return fragment;
}

function initRoomSearch() {
  const form = document.getElementById('room-search-form');
  const table = document.getElementById('rooms-table');
  const body = document.getElementById('rooms-body');
  const template = document.getElementById('room-row-template');
  const counter = document.getElementById('room-search-count');
  const empty = document.getElementById('rooms-empty');
  if (!form || !table || !body || !template || !counter || !empty) {
    return;
  }

  let timer = null;
  let requestId = 0;
  let activeController = null;

  const search = async () => {
    requestId += 1;
    const currentRequest = requestId;
    if (activeController) {
      activeController.abort();
    }
    activeController = new AbortController();

    const params = new URLSearchParams(new FormData(form));
    table.setAttribute('aria-busy', 'true');
    counter.textContent = 'Buscando habitaciones...';

    try {
      const response = await fetch(
          `${table.dataset.endpoint}?${params.toString()}`,
          {
            headers: {Accept: 'application/json'},
            credentials: 'same-origin',
            signal: activeController.signal,
          });
      if (response.status === 401) {
        window.location.href = 'login.php';
        return;
      }

      let data = null;
      try {
        data = await response.json();
      } catch (parseError) {
        data = null;
      }

      if (currentRequest !== requestId) {
        return;
      }

      if (!response.ok || !data || data.ok !== true || !Array.isArray(data.rooms)) {
        const message = data && typeof data.error === 'string'
          ? data.error
          : 'No se pudo actualizar la búsqueda.';
        counter.textContent = message;
        return;
      }

      body.replaceChildren(...data.rooms.map(
          (room) => buildRoomRow(template, room, table.dataset.imageBase)));
      counter.textContent = `${data.count} habitación(es) encontrada(s).`;
      empty.hidden = data.count > 0;
    } catch (error) {
      if (error && error.name === 'AbortError') {
        return;
      }
      if (currentRequest !== requestId) {
        return;
      }
      counter.textContent = 'No se pudo actualizar la búsqueda.';
    } finally {
      if (currentRequest === requestId) {
        table.removeAttribute('aria-busy');
      }
    }
  };

  form.addEventListener('input', () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(search, SEARCH_DEBOUNCE_MS);
  });
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    window.clearTimeout(timer);
    search();
  });
}

function initImagePreview() {
  const input = document.getElementById('room-image');
  const preview = document.getElementById('room-image-preview');
  const error = document.getElementById('room-image-error');
  if (!input || !preview || !error) {
    return;
  }
  const maxBytes = Number(input.dataset.maxBytes);
  let objectUrl = null;

  input.addEventListener('change', () => {
    const file = input.files[0];
    error.textContent = '';
    if (!file) {
      return;
    }
    if (!ALLOWED_IMAGE_TYPES.includes(file.type)) {
      error.textContent = 'Formato no permitido. Usa JPG, PNG o WebP.';
      input.value = '';
      return;
    }
    if (file.size > maxBytes) {
      error.textContent = 'La imagen supera el tamaño máximo permitido (2 MB).';
      input.value = '';
      return;
    }
    if (objectUrl) {
      URL.revokeObjectURL(objectUrl);
    }
    objectUrl = URL.createObjectURL(file);
    preview.src = objectUrl;
    preview.hidden = false;
  });
}

document.addEventListener('DOMContentLoaded', () => {
  initConfirmForms();
  initRoomSearch();
  initImagePreview();
});
