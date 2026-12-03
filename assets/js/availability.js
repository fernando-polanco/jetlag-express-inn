'use strict';

/**
 * Resolves the navigation target when selecting an available room, routing
 * unauthenticated visitors through login.php with a safe internal redirect.
 *
 * @param {string} reservationTarget Relative reservation URL with query.
 * @param {boolean} isAuthenticated Whether the guest has an active PHP session.
 * @param {string} loginUrl Login page URL.
 * @return {string} Final relative URL for navigation.
 */
function resolveRoomSelectionHref(reservationTarget, isAuthenticated, loginUrl) {
  if (isAuthenticated) {
    return reservationTarget;
  }
  const internalTarget = reservationTarget.startsWith('/')
    ? reservationTarget : `/${reservationTarget}`;
  return `${loginUrl}?redirect=${encodeURIComponent(internalTarget)}`;
}

/**
 * Builds an availability result card DOM fragment from the template.
 *
 * @param {HTMLTemplateElement} template Card template element.
 * @param {Object} room Room catalog entry returned by the backend.
 * @param {{
 *   checkin: string,
 *   checkout: string,
 *   nights: number,
 *   adults: number,
 *   children: number
 * }} criteria Validated search criteria.
 * @param {boolean} isAuthenticated Whether the guest has an active PHP session.
 * @param {string} loginUrl Login page URL.
 * @return {DocumentFragment} Populated card fragment.
 */
function buildAvailabilityCard(
    template, room, criteria, isAuthenticated, loginUrl) {
  const roomsApi = window.JetlagRooms;
  const fragment = template.content.cloneNode(true);

  const image = fragment.querySelector('[data-field="image"]');
  image.src = room.image_url;
  image.alt = `Vista de ${room.name}`;

  fragment.querySelector('[data-field="name"]').textContent = room.name;
  const roomTypeEl = fragment.querySelector('[data-field="room-type"]');
  if (roomTypeEl) {
    roomTypeEl.textContent = room.room_type_name || '';
  }
  fragment.querySelector('[data-field="description"]').textContent =
    room.description;
  fragment.querySelector('[data-field="capacity"]').textContent =
    roomsApi.formatCount(room.capacity, 'huésped', 'huéspedes');
  fragment.querySelector('[data-field="stay"]').textContent =
    `${roomsApi.formatDisplayDate(criteria.checkin)} al `
    + `${roomsApi.formatDisplayDate(criteria.checkout)} `
    + `(${roomsApi.formatCount(criteria.nights, 'noche', 'noches')})`;
  fragment.querySelector('[data-field="guests"]').textContent =
    roomsApi.formatGuests(criteria.adults, criteria.children);

  const targetUrl = roomsApi.buildReservationUrl({
    room: room.slug,
    checkin: criteria.checkin,
    checkout: criteria.checkout,
    adults: criteria.adults,
    children: criteria.children,
  });

  const bookLink = fragment.querySelector('[data-field="book-link"]');
  bookLink.href = resolveRoomSelectionHref(
      targetUrl, isAuthenticated, loginUrl);

  return fragment;
}

/**
 * Initializes the independent availability results page.
 */
function initAvailabilityPage() {
  const roomsApi = window.JetlagRooms;
  const pageSection = document.querySelector('.availability-page');
  const criteriaBar = document.getElementById('availability-criteria-bar');
  const resultsCountEl = document.getElementById('availability-results-count');
  const loadingEl = document.getElementById('availability-loading');
  const missingEl = document.getElementById('availability-missing');
  const invalidEl = document.getElementById('availability-invalid');
  const invalidListEl = document.getElementById('availability-invalid-list');
  const errorEl = document.getElementById('availability-error');
  const errorMsgEl = document.getElementById('availability-error-message');
  const emptyEl = document.getElementById('availability-empty');
  const listEl = document.getElementById('availability-list');
  const cardTemplate = document.getElementById('availability-card-template');
  const modifyLink = document.getElementById('modify-search-link');
  const invalidModifyLink = document.getElementById('invalid-modify-link');
  const emptyModifyLink = document.getElementById('empty-modify-link');
  const retryBtn = document.getElementById('availability-retry-btn');

  if (!pageSection || !loadingEl || !missingEl || !invalidEl || !errorEl
      || !emptyEl || !listEl || !cardTemplate) {
    return;
  }

  const searchUrl = pageSection.dataset.searchUrl
    || 'actions/availability-search.php';
  const loginUrl = pageSection.dataset.loginUrl || 'login.php';
  const isAuthenticated = pageSection.dataset.authenticated === '1';

  /**
   * Shows only the requested state container and hides all others.
   *
   * @param {HTMLElement} activeEl Element to keep visible.
   */
  function showOnlyState(activeEl) {
    [loadingEl, missingEl, invalidEl, errorEl, emptyEl, listEl].forEach(
        (el) => {
          el.hidden = el !== activeEl;
        });
  }

  /**
   * Populates the search criteria summary bar and "Modificar búsqueda" links.
   *
   * @param {{
   *   checkin: string,
   *   checkout: string,
   *   nights: number,
   *   adults: number,
   *   children: number
   * }} criteria Validated search criteria.
   */
  function renderCriteriaBar(criteria) {
    document.getElementById('criteria-checkin').textContent =
      roomsApi.formatDisplayDate(criteria.checkin);
    document.getElementById('criteria-checkout').textContent =
      roomsApi.formatDisplayDate(criteria.checkout);
    document.getElementById('criteria-nights').textContent =
      roomsApi.formatCount(criteria.nights, 'noche', 'noches');
    document.getElementById('criteria-adults').textContent =
      roomsApi.formatCount(criteria.adults, 'adulto', 'adultos');
    document.getElementById('criteria-children').textContent =
      roomsApi.formatCount(criteria.children, 'niño', 'niños');

    const modifyUrl = roomsApi.buildModifySearchUrl(criteria);
    if (modifyLink) {
      modifyLink.href = modifyUrl;
    }
    if (emptyModifyLink) {
      emptyModifyLink.href = modifyUrl;
    }
    if (criteriaBar) {
      criteriaBar.hidden = false;
    }
  }

  /**
   * Renders the invalid-parameters state with error details and a return link.
   *
   * @param {Array<string>} messages Validation error messages.
   * @param {Object} rawCriteria Raw query criteria to preserve on return.
   */
  function renderInvalidState(messages, rawCriteria) {
    if (invalidListEl) {
      invalidListEl.replaceChildren(...messages.map((message) => {
        const item = document.createElement('li');
        item.textContent = message;
        return item;
      }));
    }
    if (invalidModifyLink) {
      invalidModifyLink.href = roomsApi.buildModifySearchUrl(rawCriteria);
    }
    showOnlyState(invalidEl);
  }

  /**
   * Queries the backend availability endpoint and renders the matching state.
   */
  async function evaluateAvailability() {
    showOnlyState(loadingEl);
    if (criteriaBar) {
      criteriaBar.hidden = true;
    }
    if (resultsCountEl) {
      resultsCountEl.hidden = true;
      resultsCountEl.textContent = '';
    }

    if (!roomsApi) {
      showOnlyState(errorEl);
      return;
    }

    const params = new URLSearchParams(window.location.search);
    const rawCheckIn = (params.get('checkin') || '').trim();
    const rawCheckOut = (params.get('checkout') || '').trim();
    const rawAdults = (params.get('adults') || '').trim();
    const rawChildren = params.has('children')
      ? (params.get('children') || '').trim() : '0';

    if (!rawCheckIn && !rawCheckOut && !rawAdults) {
      showOnlyState(missingEl);
      return;
    }

    const rawCriteria = {
      checkin: rawCheckIn,
      checkout: rawCheckOut,
      adults: rawAdults,
      children: rawChildren,
    };

    try {
      const query = new URLSearchParams({
        checkin: rawCheckIn,
        checkout: rawCheckOut,
        adults: rawAdults,
        children: rawChildren,
      });
      const response = await fetch(`${searchUrl}?${query.toString()}`, {
        method: 'GET',
        headers: {Accept: 'application/json'},
        cache: 'no-store',
      });

      const payload = await response.json();
      if (response.status === 422) {
        const messages = Array.isArray(payload.errors)
            && payload.errors.length > 0
          ? payload.errors
          : [payload.error || 'Algunos criterios de búsqueda no son válidos.'];
        renderInvalidState(messages, rawCriteria);
        return;
      }

      if (!response.ok || !payload.ok) {
        if (errorMsgEl && payload && payload.error) {
          errorMsgEl.textContent = payload.error;
        }
        showOnlyState(errorEl);
        return;
      }

      const criteria = payload.criteria;
      const availableRooms = Array.isArray(payload.rooms) ? payload.rooms : [];

      renderCriteriaBar(criteria);

      if (resultsCountEl) {
        resultsCountEl.textContent = `Se encontraron ${roomsApi.formatCount(
            availableRooms.length, 'habitación disponible',
            'habitaciones disponibles')} para tu estancia.`;
        resultsCountEl.hidden = false;
      }

      if (availableRooms.length === 0) {
        listEl.replaceChildren();
        showOnlyState(emptyEl);
        return;
      }

      listEl.replaceChildren(...availableRooms.map((room) =>
        buildAvailabilityCard(
            cardTemplate, room, criteria, isAuthenticated, loginUrl)));
      showOnlyState(listEl);
    } catch (error) {
      if (errorMsgEl) {
        errorMsgEl.textContent =
          'No se pudo conectar con el servidor para consultar disponibilidad.';
      }
      showOnlyState(errorEl);
    }
  }

  if (retryBtn) {
    retryBtn.addEventListener('click', evaluateAvailability);
  }

  evaluateAvailability();
}

document.addEventListener('DOMContentLoaded', initAvailabilityPage);
