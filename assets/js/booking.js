(() => {
  'use strict';

const RESERVATION_CODE_PREFIX = 'JEX';
const RESERVATION_CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
const RESERVATION_CODE_LENGTH = 6;
const LOGIN_PAGE_URL = 'login.html';
const BOOKING_EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const TAB_HASHES = {form: '#nueva-reserva', history: '#mis-reservas'};
const STATUS_LABELS = {confirmed: 'Confirmada', completed: 'Finalizada'};
const HOTEL_INFO = {
  name: 'Jetlag Express Inn',
  address: 'C. 15 410, Paseos de Chenkú, 97219 Mérida, Yucatán.',
  phone: '+52 (999) 657 5243',
  email: 'contacto@jetlagexpressinn.com',
};

const {
  MAX_NIGHTS,
  ROOM_IMAGE_PATH,
  addDaysToIso,
  countNights,
  formatCount,
  formatDisplayDate,
  formatGuests,
  getRoomById,
  getStoredReservations,
  getTodayIso,
  isRoomAvailable,
  parseIsoDate,
  saveStoredReservations,
  validateCapacity,
  validateCheckIn,
  validateCheckOut,
  validateGuestCount,
  validateRoom,
} = window.JetlagRooms;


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


function getReservationStatus(reservation) {
  return reservation.checkOut < getTodayIso() ? 'completed' : 'confirmed';
}

/**
 * Escapes HTML special characters to prevent markup injection.
 *
 * @param {string|number} value Raw value to escape.
 * @return {string} Escaped string safe for HTML interpolation.
 */
function escapeHtml(value) {
  return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
}

/**
 * Formats an ISO timestamp into a readable Spanish date and time string.
 *
 * @param {string} isoDateTime ISO 8601 timestamp string.
 * @return {string} Formatted timestamp or empty string if unavailable.
 */
function formatCreatedAt(isoDateTime) {
  if (!isoDateTime || typeof isoDateTime !== 'string') {
    return '';
  }
  const date = new Date(isoDateTime);
  if (Number.isNaN(date.getTime())) {
    return '';
  }
  return new Intl.DateTimeFormat('es-MX', {
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(date);
}

/**
 * Finds a stored reservation by code only if it belongs to the active user.
 *
 * @param {string} code Unique reservation code.
 * @param {string} ownerEmail Authenticated user's email address.
 * @return {Object|null} Matching reservation record or null if not owned.
 */
function findOwnedReservationByCode(code, ownerEmail) {
  if (!code || !ownerEmail) {
    return null;
  }
  return getUserReservations(ownerEmail).find(
      (reservation) => reservation.code === code) || null;
}

/**
 * Builds a standalone, print-ready HTML5 voucher for a reservation.
 *
 * @param {Object} reservation Stored reservation record.
 * @return {string} Complete HTML5 document string.
 */
function buildVoucherHtml(reservation) {
  const status = getReservationStatus(reservation);
  const statusLabel = STATUS_LABELS[status] || 'Confirmada';
  const room = getRoomById(reservation.roomId);
  const roomName = reservation.roomName || (room ? room.name : '');
  const createdAtText = formatCreatedAt(reservation.createdAt);
  const createdRow = createdAtText
    ? `<div class="row"><dt>Fecha de registro</dt>`
      + `<dd>${escapeHtml(createdAtText)}</dd></div>`
    : '';

  return `<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Comprobante ${escapeHtml(reservation.code)} | `
    + `${escapeHtml(HOTEL_INFO.name)}</title>
  <style>
    @page {
      margin: 1.5cm;
      size: auto;
    }
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }
    body {
      background: #f7f8fa;
      color: #282834;
      font-family: 'Segoe UI', Arial, sans-serif;
      line-height: 1.5;
      padding: 24px 16px;
    }
    .voucher {
      background: #fff;
      border: 1px solid #d9dce1;
      border-top: 6px solid #7fc142;
      border-radius: 8px;
      margin: 0 auto;
      max-width: 720px;
      padding: 32px;
    }
    .voucher-header {
      border-bottom: 1px solid #d9dce1;
      display: flex;
      flex-wrap: wrap;
      gap: 16px;
      justify-content: space-between;
      margin-bottom: 24px;
      padding-bottom: 18px;
    }
    .hotel-name {
      color: #282834;
      font-size: 24px;
      font-weight: 700;
    }
    .hotel-meta {
      color: #5a5d66;
      font-size: 13px;
      margin-top: 4px;
    }
    .voucher-badge-wrap {
      text-align: right;
    }
    .voucher-title {
      color: #5a5d66;
      font-size: 12px;
      font-weight: 600;
      letter-spacing: 0.6px;
      text-transform: uppercase;
    }
    .voucher-code {
      color: #282834;
      font-size: 20px;
      font-weight: 700;
      margin: 2px 0 6px;
    }
    .status-pill {
      border: 1px solid #2e7d32;
      border-radius: 999px;
      color: #2e7d32;
      display: inline-block;
      font-size: 12px;
      font-weight: 600;
      padding: 2px 10px;
      text-transform: uppercase;
    }
    .section-title {
      color: #282834;
      font-size: 15px;
      font-weight: 600;
      margin: 20px 0 10px;
    }
    .details {
      border: 1px solid #d9dce1;
      border-radius: 6px;
      padding: 4px 16px;
    }
    .row {
      border-bottom: 1px solid #d9dce1;
      display: flex;
      gap: 16px;
      justify-content: space-between;
      padding: 10px 0;
    }
    .row:last-child {
      border-bottom: none;
    }
    .row dt {
      color: #5a5d66;
      font-size: 13px;
    }
    .row dd {
      color: #282834;
      font-size: 14px;
      font-weight: 600;
      text-align: right;
    }
    .voucher-footer {
      border-top: 1px solid #d9dce1;
      color: #5a5d66;
      font-size: 12px;
      margin-top: 24px;
      padding-top: 14px;
      text-align: center;
    }
    .print-hint {
      color: #5a5d66;
      font-size: 12px;
      margin-top: 12px;
      text-align: center;
    }
    @media print {
      body {
        background: #fff;
        color: #000;
        padding: 0;
      }
      .voucher {
        border: 1px solid #d9dce1;
        border-radius: 0;
        max-width: 100%;
        padding: 20px;
      }
      .print-hint {
        display: none;
      }
    }
  </style>
</head>
<body>
  <main class="voucher">
    <header class="voucher-header">
      <div>
        <h1 class="hotel-name">${escapeHtml(HOTEL_INFO.name)}</h1>
        <p class="hotel-meta">${escapeHtml(HOTEL_INFO.address)}</p>
        <p class="hotel-meta">Tel: ${escapeHtml(HOTEL_INFO.phone)} | `
          + `${escapeHtml(HOTEL_INFO.email)}</p>
      </div>
      <div class="voucher-badge-wrap">
        <p class="voucher-title">Comprobante de reservación</p>
        <p class="voucher-code">${escapeHtml(reservation.code)}</p>
        <span class="status-pill">${escapeHtml(statusLabel)}</span>
      </div>
    </header>

    <h2 class="section-title">Datos del huésped y estancia</h2>
    <dl class="details">
      <div class="row">
        <dt>Huésped</dt>
        <dd>${escapeHtml(reservation.guestName || 'Huésped')}</dd>
      </div>
      <div class="row">
        <dt>Correo de contacto</dt>
        <dd>${escapeHtml(reservation.contactEmail)}</dd>
      </div>
      <div class="row">
        <dt>Habitación</dt>
        <dd>${escapeHtml(roomName)}</dd>
      </div>
      <div class="row">
        <dt>Fecha de llegada</dt>
        <dd>${escapeHtml(formatDisplayDate(reservation.checkIn))}</dd>
      </div>
      <div class="row">
        <dt>Fecha de salida</dt>
        <dd>${escapeHtml(formatDisplayDate(reservation.checkOut))}</dd>
      </div>
      <div class="row">
        <dt>Noches</dt>
        <dd>${escapeHtml(formatCount(reservation.nights, 'noche', 'noches'))}</dd>
      </div>
      <div class="row">
        <dt>Adultos</dt>
        <dd>${escapeHtml(formatCount(reservation.adults, 'adulto', 'adultos'))}</dd>
      </div>
      <div class="row">
        <dt>Niños</dt>
        <dd>${escapeHtml(formatCount(reservation.children, 'niño', 'niños'))}</dd>
      </div>
      ${createdRow}
    </dl>

    <footer class="voucher-footer">
      <p>Presenta este comprobante al llegar a recepción. `
        + `Este documento es informativo y no constituye un comprobante fiscal `
        + `ni de pago.</p>
    </footer>
  </main>
  <p class="print-hint">Puedes imprimir o guardar este comprobante como PDF `
    + `desde tu navegador (Ctrl+P / Cmd+P).</p>
</body>
</html>`;
}

/**
 * Generates and downloads a standalone HTML voucher for an owned reservation.
 *
 * @param {string} code Unique reservation code.
 * @param {{email: string}} session Active user session.
 */
function downloadReservationVoucher(code, session) {
  const reservation = findOwnedReservationByCode(code, session.email);
  if (!reservation) {
    return;
  }

  const html = buildVoucherHtml(reservation);
  const safeCode = String(reservation.code).replace(/[^A-Za-z0-9_-]/g, '');
  const fileName = `comprobante-${safeCode || 'reserva'}.html`;
  const blob = new Blob([html], {type: 'text/html;charset=utf-8'});
  const objectUrl = URL.createObjectURL(blob);
  const link = document.createElement('a');

  link.href = objectUrl;
  link.download = fileName;
  link.hidden = true;
  document.body.appendChild(link);

  try {
    link.click();
  } finally {
    document.body.removeChild(link);
    window.setTimeout(() => {
      URL.revokeObjectURL(objectUrl);
    }, 1000);
  }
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
    const downloadBtn = document.getElementById(
        'download-confirmation-voucher-btn');
    if (downloadBtn) {
      downloadBtn.dataset.reservationCode = '';
    }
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
      if (parseIsoDate(checkOut) && checkOut > checkIn
          && countNights(checkIn, checkOut) <= MAX_NIGHTS) {
        checkOutInput.value = checkOut;
      }
    }

    const adults = params.get('adults');
    if (adults !== null && adults.trim() !== ''
        && Number.isInteger(Number(adults)) && Number(adults) >= 1) {
      adultsInput.value = String(Number(adults));
    }
    const children = params.get('children');
    if (children !== null && children.trim() !== ''
        && Number.isInteger(Number(children)) && Number(children) >= 0) {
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

    const downloadBtn = document.getElementById(
        'download-confirmation-voucher-btn');
    if (downloadBtn) {
      downloadBtn.dataset.reservationCode = reservation.code;
    }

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

  const downloadBtn = fragment.querySelector(
      '[data-action="download-voucher"]');
  if (downloadBtn) {
    downloadBtn.dataset.reservationCode = reservation.code;
    downloadBtn.setAttribute(
        'aria-label',
        `Descargar comprobante de la reserva ${reservation.code}`);
  }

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

/**
 * Binds voucher download handlers for confirmation and reservation history.
 *
 * @param {{email: string}} session Active user session.
 */
function initVoucherDownloadActions(session) {
  const confirmationBtn = document.getElementById(
      'download-confirmation-voucher-btn');
  if (confirmationBtn) {
    confirmationBtn.addEventListener('click', () => {
      const code = confirmationBtn.dataset.reservationCode;
      if (code) {
        downloadReservationVoucher(code, session);
      }
    });
  }

  const historyPanel = document.getElementById('my-reservations-panel');
  if (historyPanel) {
    historyPanel.addEventListener('click', (event) => {
      const button = event.target.closest('[data-action="download-voucher"]');
      if (!button) {
        return;
      }
      const code = button.dataset.reservationCode;
      if (code) {
        downloadReservationVoucher(code, session);
      }
    });
  }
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
  initVoucherDownloadActions(session);
  renderReservations(session);
});
})();
