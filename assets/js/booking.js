'use strict';

const RESERVATIONS_STORAGE_KEY = 'jetlag_reservations';
const MS_PER_DAY = 86400000;
const MAX_NIGHTS = 30;
const RESERVATION_CODE_PREFIX = 'JEX';
const RESERVATION_CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
const RESERVATION_CODE_LENGTH = 6;
const ROOM_IMAGE_PATH = 'assets/images/rooms/';
const LOGIN_PAGE_URL = 'login.html';
const BOOKING_EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const ISO_DATE_PATTERN = /^(\d{4})-(\d{2})-(\d{2})$/;
const TAB_HASHES = {form: '#nueva-reserva', history: '#mis-reservas'};
const STATUS_LABELS = {confirmed: 'Confirmada', completed: 'Finalizada'};
const WEEKDAYS_SHORT = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
const MONTHS_SHORT = [
  'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov',
  'dic',
];


const ROOMS = [
  {
    id: 'estandar',
    name: 'Habitación Estándar',
    image: 'room-1.png',
    capacity: 2,
    description: 'Cama matrimonial, escritorio funcional y aislamiento '
        + 'acústico ideal para escalas cortas.',
  },
  {
    id: 'estudio-express',
    name: 'Estudio Express',
    image: 'room-2.png',
    capacity: 2,
    description: 'Espacio compacto con cafetera, Wi-Fi de alta velocidad y '
        + 'check-in prioritario.',
  },
  {
    id: 'doble-ejecutiva',
    name: 'Doble Ejecutiva',
    image: 'room-3.png',
    capacity: 4,
    description: 'Dos camas queen, zona de trabajo ergonómica y desayuno '
        + 'continental incluido.',
  },
  {
    id: 'suite-junior',
    name: 'Suite Junior',
    image: 'room-4.png',
    capacity: 3,
    description: 'Sala de estar independiente, cama king size y ventanales '
        + 'con cortinas blackout.',
  },
  {
    id: 'deluxe-vista',
    name: 'Deluxe con Vista',
    image: 'room-5.png',
    capacity: 3,
    description: 'Vista panorámica a los jardines, minibar de cortesía y '
        + 'amenidades premium.',
  },
  {
    id: 'suite-familiar',
    name: 'Suite Familiar',
    image: 'room-6.png',
    capacity: 6,
    description: 'Amplia distribución con dos recámaras conectadas para '
        + 'viajar cómodamente en grupo.',
  },
  {
    id: 'suite-panoramica',
    name: 'Suite Panorámica',
    image: 'room-7.png',
    capacity: 4,
    description: 'Terraza privada, tina de hidromasaje y acceso directo al '
        + 'área de spa.',
  },
  {
    id: 'suite-presidencial',
    name: 'Suite Presidencial',
    image: 'room-8.png',
    capacity: 4,
    description: 'Nuestra máxima experiencia de lujo con comedor privado y '
        + 'servicio personalizado 24/7.',
  },
];


function getRoomById(roomId) {
  return ROOMS.find((room) => room.id === roomId) || null;
}


function padTwoDigits(value) {
  return String(value).padStart(2, '0');
}


function toIsoDate(date) {
  return `${date.getFullYear()}-${padTwoDigits(date.getMonth() + 1)}`
    + `-${padTwoDigits(date.getDate())}`;
}


function parseIsoDate(value) {
  const match = ISO_DATE_PATTERN.exec(value || '');
  if (!match) {
    return null;
  }
  const date = new Date(Number(match[1]), Number(match[2]) - 1,
      Number(match[3]));
  return toIsoDate(date) === value ? date : null;
}

function getTodayIso() {
  return toIsoDate(new Date());
}


function addDaysToIso(isoDate, days) {
  const date = parseIsoDate(isoDate);
  date.setDate(date.getDate() + days);
  return toIsoDate(date);
}


function countNights(checkIn, checkOut) {
  const start = parseIsoDate(checkIn);
  const end = parseIsoDate(checkOut);
  if (!start || !end) {
    return 0;
  }
  return Math.round((end.getTime() - start.getTime()) / MS_PER_DAY);
}


function formatDisplayDate(isoDate) {
  const date = parseIsoDate(isoDate);
  if (!date) {
    return '—';
  }
  return `${WEEKDAYS_SHORT[date.getDay()]}, ${date.getDate()} `
    + `${MONTHS_SHORT[date.getMonth()]} ${date.getFullYear()}`;
}


function formatCount(count, singular, plural) {
  return `${count} ${count === 1 ? singular : plural}`;
}


function formatGuests(adults, children) {
  const adultsText = formatCount(adults, 'adulto', 'adultos');
  if (children > 0) {
    return `${adultsText}, ${formatCount(children, 'niño', 'niños')}`;
  }
  return adultsText;
}


function getStoredReservations() {
  const raw = window.localStorage.getItem(RESERVATIONS_STORAGE_KEY);
  if (!raw) {
    return [];
  }
  try {
    const parsed = JSON.parse(raw);
    return Array.isArray(parsed) ? parsed : [];
  } catch (error) {
    return [];
  }
}


function saveStoredReservations(reservations) {
  window.localStorage.setItem(
      RESERVATIONS_STORAGE_KEY, JSON.stringify(reservations));
}


function getUserReservations(ownerEmail) {
  const normalized = ownerEmail.toLowerCase();
  return getStoredReservations().filter(
      (reservation) => reservation.ownerEmail === normalized);
}

function generateReservationCode(existing) {
  let code = '';
  do {
    let suffix = '';
    for (let i = 0; i < RESERVATION_CODE_LENGTH; i += 1) {
      suffix += RESERVATION_CODE_ALPHABET.charAt(
          Math.floor(Math.random() * RESERVATION_CODE_ALPHABET.length));
    }
    code = `${RESERVATION_CODE_PREFIX}-${suffix}`;
  } while (existing.some((reservation) => reservation.code === code));
  return code;
}


function isRoomAvailable(roomId, checkIn, checkOut) {
  return !getStoredReservations().some((reservation) =>
    reservation.roomId === roomId
      && reservation.checkIn < checkOut
      && checkIn < reservation.checkOut);
}


function getReservationStatus(reservation) {
  return reservation.checkOut < getTodayIso() ? 'completed' : 'confirmed';
}


function validateRoom(roomId) {
  if (!roomId) {
    return 'Selecciona una habitación.';
  }
  if (!getRoomById(roomId)) {
    return 'La habitación seleccionada no es válida.';
  }
  return '';
}


function validateCheckIn(checkIn) {
  if (!checkIn) {
    return 'Selecciona la fecha de llegada.';
  }
  if (!parseIsoDate(checkIn)) {
    return 'La fecha de llegada no es válida.';
  }
  if (checkIn < getTodayIso()) {
    return 'La fecha de llegada no puede ser anterior a hoy.';
  }
  return '';
}

function validateCheckOut(checkIn, checkOut) {
  if (!checkOut) {
    return 'Selecciona la fecha de salida.';
  }
  if (!parseIsoDate(checkOut)) {
    return 'La fecha de salida no es válida.';
  }
  if (!parseIsoDate(checkIn)) {
    return '';
  }
  if (checkOut <= checkIn) {
    return 'La salida debe ser posterior a la llegada.';
  }
  if (countNights(checkIn, checkOut) > MAX_NIGHTS) {
    return `La estancia máxima es de ${MAX_NIGHTS} noches.`;
  }
  return '';
}


function validateGuestCount(value, min, emptyMessage, invalidMessage) {
  if (value.trim() === '') {
    return min > 0 ? emptyMessage : '';
  }
  const parsed = Number(value);
  if (!Number.isInteger(parsed) || parsed < min) {
    return invalidMessage;
  }
  return '';
}


function validateCapacity(roomId, adults, children) {
  const room = getRoomById(roomId);
  if (room && adults + children > room.capacity) {
    return `La ${room.name} admite máximo `
      + `${formatCount(room.capacity, 'huésped', 'huéspedes')}.`;
  }
  return '';
}


function validateContactEmail(email) {
  const trimmed = email.trim();
  if (!trimmed) {
    return 'El correo de contacto es obligatorio.';
  }
  if (!BOOKING_EMAIL_PATTERN.test(trimmed)) {
    return 'Ingresa un correo electrónico válido (ej. usuario@dominio.com).';
  }
  return '';
}




function setBookingFieldError(inputEl, message) {
  const errorEl = document.getElementById(`${inputEl.id}-error`);
  inputEl.classList.toggle('is-invalid', Boolean(message));
  if (message) {
    inputEl.setAttribute('aria-invalid', 'true');
  } else {
    inputEl.removeAttribute('aria-invalid');
  }
  if (errorEl) {
    errorEl.textContent = message;
  }
}


function showBookingFeedback(feedbackEl, message, type) {
  feedbackEl.textContent = message;
  feedbackEl.classList.remove('is-error', 'is-success');
  feedbackEl.classList.add(type === 'success' ? 'is-success' : 'is-error');
  feedbackEl.hidden = false;
}


function clearBookingFeedback(feedbackEl) {
  feedbackEl.hidden = true;
  feedbackEl.textContent = '';
  feedbackEl.classList.remove('is-error', 'is-success');
}

function closeUserDropdown() {
  const dropdown = document.getElementById('user-dropdown');
  const button = document.getElementById('user-menu-btn');
  if (dropdown) {
    dropdown.hidden = true;
  }
  if (button) {
    button.setAttribute('aria-expanded', 'false');
  }
}


function initBookingTabs() {
  const tabs = {
    form: document.getElementById('tab-new-reservation'),
    history: document.getElementById('tab-my-reservations'),
  };
  const panels = {
    form: document.getElementById('new-reservation-panel'),
    history: document.getElementById('my-reservations-panel'),
  };


  function activateTab(name, updateHash) {
    Object.keys(tabs).forEach((key) => {
      const isActive = key === name;
      tabs[key].classList.toggle('is-active', isActive);
      tabs[key].setAttribute('aria-selected', String(isActive));
      panels[key].hidden = !isActive;
    });
    if (updateHash) {
      window.history.replaceState(null, '', TAB_HASHES[name]);
    }
  }


  function syncWithHash() {
    activateTab(
        window.location.hash === TAB_HASHES.history ? 'history' : 'form',
        false);
  }

  tabs.form.addEventListener('click', () => {
    activateTab('form', true);
  });
  tabs.history.addEventListener('click', () => {
    activateTab('history', true);
  });

  ['new-reservation-btn', 'go-new-reservation-btn'].forEach((id) => {
    const button = document.getElementById(id);
    if (button) {
      button.addEventListener('click', () => {
        activateTab('form', true);
      });
    }
  });

  window.addEventListener('hashchange', syncWithHash);
  syncWithHash();
}


function initReservationForm(session) {
  const form = document.getElementById('reservation-form');
  const feedbackEl = document.getElementById('reservation-feedback');
  const roomInput = document.getElementById('reservation-room');
  const checkInInput = document.getElementById('reservation-check-in');
  const checkOutInput = document.getElementById('reservation-check-out');
  const adultsInput = document.getElementById('reservation-adults');
  const childrenInput = document.getElementById('reservation-children');
  const emailInput = document.getElementById('reservation-email');
  const guestsHint = document.getElementById('reservation-guests-hint');
  const confirmationEl = document.getElementById('reservation-confirmation');
  const newReservationBtn = document.getElementById('new-reservation-btn');

  if (!form || !roomInput || !checkInInput || !checkOutInput
      || !adultsInput || !childrenInput || !emailInput) {
    return;
  }

  const fields = [
    roomInput, checkInInput, checkOutInput, adultsInput, childrenInput,
    emailInput,
  ];


  function setText(id, text) {
    const element = document.getElementById(id);
    if (element) {
      element.textContent = text;
    }
  }


  function readGuests() {
    return {
      adults: Number(adultsInput.value),
      children: childrenInput.value.trim() === ''
        ? 0 : Number(childrenInput.value),
    };
  }


  function updateDateLimits() {
    const today = getTodayIso();
    checkInInput.min = today;
    const minCheckOut = parseIsoDate(checkInInput.value)
      ? addDaysToIso(checkInInput.value, 1) : addDaysToIso(today, 1);
    checkOutInput.min = minCheckOut;
  }


  function updateSummary() {
    const room = getRoomById(roomInput.value);
    const summaryCard = document.getElementById('summary-room-card');
    const summaryEmpty = document.getElementById('summary-empty');
    const summaryImage = document.getElementById('summary-room-image');

    summaryCard.hidden = room === null;
    summaryEmpty.hidden = room !== null;

    if (room) {
      summaryImage.src = `${ROOM_IMAGE_PATH}${room.image}`;
      summaryImage.alt = `Vista de ${room.name}`;
      setText('summary-room-name', room.name);
      setText('summary-room-description', room.description);
      setText('summary-capacity',
          formatCount(room.capacity, 'huésped', 'huéspedes'));
      guestsHint.textContent = `Capacidad máxima de la habitación: `
        + `${formatCount(room.capacity, 'huésped', 'huéspedes')} `
        + '(adultos y niños).';
    } else {
      setText('summary-capacity', '—');
      guestsHint.textContent =
        'Selecciona una habitación para conocer su capacidad máxima.';
    }

    setText('summary-check-in', formatDisplayDate(checkInInput.value));
    setText('summary-check-out', formatDisplayDate(checkOutInput.value));

    const nights = countNights(checkInInput.value, checkOutInput.value);
    setText('summary-nights',
        nights > 0 ? formatCount(nights, 'noche', 'noches') : '—');

    const {adults, children} = readGuests();
    const hasValidAdults = Number.isInteger(adults) && adults >= 1
      && adultsInput.value.trim() !== '';
    const hasValidChildren = Number.isInteger(children) && children >= 0;
    setText('summary-guests',
        hasValidAdults && hasValidChildren
          ? formatGuests(adults, children) : '—');
  }


  function clearAllErrors() {
    fields.forEach((field) => {
      setBookingFieldError(field, '');
    });
    clearBookingFeedback(feedbackEl);
  }

  function resetForm() {
    form.reset();
    clearAllErrors();
    emailInput.value = session.email;
    updateDateLimits();
    updateSummary();
    confirmationEl.hidden = true;
    form.hidden = false;
  }

  function applyQueryPrefill() {
    const params = new URLSearchParams(window.location.search);
    const today = getTodayIso();

    const roomId = params.get('room');
    if (roomId && getRoomById(roomId)) {
      roomInput.value = roomId;
    }

    const checkIn = params.get('checkin') || '';
    const checkOut = params.get('checkout') || '';
    if (parseIsoDate(checkIn) && checkIn >= today) {
      checkInInput.value = checkIn;
      if (parseIsoDate(checkOut) && checkOut > checkIn) {
        checkOutInput.value = checkOut;
      }
    }

    const adults = params.get('adults');
    if (adults && Number.isInteger(Number(adults)) && Number(adults) >= 1) {
      adultsInput.value = String(Number(adults));
    }
    const children = params.get('children');
    if (children && Number.isInteger(Number(children))
        && Number(children) >= 0) {
      childrenInput.value = String(Number(children));
    }
  }


  function showConfirmation(reservation) {
    const checkInText = formatDisplayDate(reservation.checkIn);
    const checkOutText = formatDisplayDate(reservation.checkOut);

    setText('confirmation-message',
        `Hemos enviado la confirmación a ${reservation.contactEmail}.`);
    setText('confirmation-code', reservation.code);
    setText('confirmation-room', reservation.roomName);
    setText('confirmation-check-in', checkInText);
    setText('confirmation-check-out', checkOutText);
    setText('confirmation-guests',
        formatGuests(reservation.adults, reservation.children));
    setText('confirmation-email', reservation.contactEmail);
    setText('confirmation-subject',
        `Confirmación de tu reserva ${reservation.code} - Jetlag Express Inn`);
    setText('confirmation-body',
        `Hola ${reservation.guestName}, tu reserva en la ${reservation.roomName}`
        + ` está confirmada del ${checkInText} al ${checkOutText}`
        + ` (${formatCount(reservation.nights, 'noche', 'noches')}).`
        + ' ¡Te esperamos!');

    form.hidden = true;
    confirmationEl.hidden = false;

    const title = document.getElementById('confirmation-title');
    title.focus();
    confirmationEl.scrollIntoView({behavior: 'smooth', block: 'start'});
  }

  fields.forEach((field) => {
    field.addEventListener('input', () => {
      setBookingFieldError(field, '');
      clearBookingFeedback(feedbackEl);
      if (field === roomInput || field === adultsInput
          || field === childrenInput) {
        setBookingFieldError(adultsInput, '');
        setBookingFieldError(childrenInput, '');
      }
      if (field === checkInInput) {
        setBookingFieldError(checkOutInput, '');
        updateDateLimits();
      }
      updateSummary();
    });
  });

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearBookingFeedback(feedbackEl);

    const values = {
      roomId: roomInput.value,
      checkIn: checkInInput.value,
      checkOut: checkOutInput.value,
      email: emailInput.value.trim().toLowerCase(),
    };
    const errors = new Map([
      [roomInput, validateRoom(values.roomId)],
      [checkInInput, validateCheckIn(values.checkIn)],
      [checkOutInput, validateCheckOut(values.checkIn, values.checkOut)],
      [adultsInput, validateGuestCount(
          adultsInput.value, 1,
          'Indica el número de adultos.',
          'Debe haber al menos 1 adulto (número entero).')],
      [childrenInput, validateGuestCount(
          childrenInput.value, 0, '',
          'El número de niños debe ser un entero de 0 o más.')],
      [emailInput, validateContactEmail(emailInput.value)],
    ]);

    if (!errors.get(adultsInput) && !errors.get(childrenInput)) {
      const {adults, children} = readGuests();
      errors.set(adultsInput,
          validateCapacity(values.roomId, adults, children));
    }

    let firstInvalid = null;
    errors.forEach((message, field) => {
      setBookingFieldError(field, message);
      if (message && firstInvalid === null) {
        firstInvalid = field;
      }
    });

    if (firstInvalid !== null) {
      showBookingFeedback(
          feedbackEl,
          'Revisa los campos marcados antes de solicitar tu reserva.',
          'error');
      firstInvalid.focus();
      return;
    }

    const room = getRoomById(values.roomId);
    if (!isRoomAvailable(room.id, values.checkIn, values.checkOut)) {
      showBookingFeedback(
          feedbackEl,
          `La ${room.name} no está disponible del `
          + `${formatDisplayDate(values.checkIn)} al `
          + `${formatDisplayDate(values.checkOut)}. `
          + 'Prueba con otras fechas u otra habitación.',
          'error');
      return;
    }

    const {adults, children} = readGuests();
    const stored = getStoredReservations();
    const nowIso = new Date().toISOString();
    const reservation = {
      code: generateReservationCode(stored),
      ownerEmail: session.email.toLowerCase(),
      guestName: session.name || 'Huésped',
      roomId: room.id,
      roomName: room.name,
      checkIn: values.checkIn,
      checkOut: values.checkOut,
      nights: countNights(values.checkIn, values.checkOut),
      adults,
      children,
      contactEmail: values.email,
      status: 'confirmed',
      createdAt: nowIso,
      notifiedAt: nowIso,
    };

    stored.push(reservation);
    saveStoredReservations(stored);

    renderReservations(session);
    showConfirmation(reservation);
  });

  if (newReservationBtn) {
    newReservationBtn.addEventListener('click', resetForm);
  }

  emailInput.value = session.email;
  applyQueryPrefill();
  updateDateLimits();
  updateSummary();
}


function buildReservationCard(template, reservation) {
  const fragment = template.content.cloneNode(true);
  const room = getRoomById(reservation.roomId);
  const status = getReservationStatus(reservation);


  function setField(name, text) {
    fragment.querySelector(`[data-field="${name}"]`).textContent = text;
  }

  const image = fragment.querySelector('[data-field="image"]');
  if (room) {
    image.src = `${ROOM_IMAGE_PATH}${room.image}`;
  }
  image.alt = `Vista de ${reservation.roomName}`;

  setField('room', reservation.roomName);
  setField('code', reservation.code);
  setField('check-in', formatDisplayDate(reservation.checkIn));
  setField('check-out', formatDisplayDate(reservation.checkOut));
  setField('nights', formatCount(reservation.nights, 'noche', 'noches'));
  setField('guests', formatGuests(reservation.adults, reservation.children));
  setField('email', reservation.contactEmail);

  const badge = fragment.querySelector('[data-field="status"]');
  badge.textContent = STATUS_LABELS[status];
  badge.classList.add(`is-${status}`);

  fragment.querySelector('.reservation-card')
      .classList.toggle('is-past', status === 'completed');
  return fragment;
}

function renderReservations(session) {
  const template = document.getElementById('reservation-card-template');
  const upcomingGroup = document.getElementById('upcoming-group');
  const upcomingList = document.getElementById('upcoming-list');
  const pastGroup = document.getElementById('past-group');
  const pastList = document.getElementById('past-list');
  const emptyState = document.getElementById('reservations-empty');
  const countEl = document.getElementById('reservations-count');

  if (!template || !upcomingList || !pastList) {
    return;
  }

  const reservations = getUserReservations(session.email);
  const upcoming = reservations
      .filter((item) => getReservationStatus(item) === 'confirmed')
      .sort((a, b) => a.checkIn.localeCompare(b.checkIn));
  const past = reservations
      .filter((item) => getReservationStatus(item) === 'completed')
      .sort((a, b) => b.checkIn.localeCompare(a.checkIn));

  upcomingList.replaceChildren(
      ...upcoming.map((item) => buildReservationCard(template, item)));
  pastList.replaceChildren(
      ...past.map((item) => buildReservationCard(template, item)));

  upcomingGroup.hidden = upcoming.length === 0;
  pastGroup.hidden = past.length === 0;
  emptyState.hidden = reservations.length > 0;
  countEl.textContent = reservations.length === 0
    ? ''
    : `Tienes ${formatCount(reservations.length, 'reserva', 'reservas')} `
      + `registrada${reservations.length === 1 ? '' : 's'}.`;
}

document.addEventListener('DOMContentLoaded', () => {

  const session = window.JetlagAuth ? window.JetlagAuth.getActiveSession() : null;
  if (!session) {
    const returnTarget = `reservations.html${window.location.search}`
      + `${window.location.hash}`;
    window.location.href =
      `${LOGIN_PAGE_URL}?redirect=${encodeURIComponent(returnTarget)}`;
    return;
  }

  document.querySelectorAll('#user-dropdown a').forEach((link) => {
    link.addEventListener('click', closeUserDropdown);
  });

  initBookingTabs();
  initReservationForm(session);
  renderReservations(session);
});
