'use strict';

const RESERVATIONS_STORAGE_KEY = 'jetlag_reservations';
const MS_PER_DAY = 86400000;
const MAX_NIGHTS = 30;
const ROOM_IMAGE_PATH = 'assets/images/rooms/';
const ISO_DATE_PATTERN = /^(\d{4})-(\d{2})-(\d{2})$/;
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

/**
 * Finds a room definition in the catalog by its identifier.
 *
 * @param {string} roomId Room identifier.
 * @return {Object|null} Matching room object or null if not found.
 */
function getRoomById(roomId) {
  return ROOMS.find((room) => room.id === roomId) || null;
}

/**
 * Pads a numeric value to two digits with leading zero.
 *
 * @param {number} value Numeric value.
 * @return {string} Zero-padded string.
 */
function padTwoDigits(value) {
  return String(value).padStart(2, '0');
}

/**
 * Formats a Date instance into an ISO calendar date string (YYYY-MM-DD).
 *
 * @param {Date} date Local Date instance.
 * @return {string} ISO date string.
 */
function toIsoDate(date) {
  return `${date.getFullYear()}-${padTwoDigits(date.getMonth() + 1)}`
    + `-${padTwoDigits(date.getDate())}`;
}

/**
 * Parses an ISO date string (YYYY-MM-DD) into a local Date, validating calendar
 * accuracy.
 *
 * @param {string} value Raw ISO date string.
 * @return {Date|null} Parsed Date or null if invalid.
 */
function parseIsoDate(value) {
  const match = ISO_DATE_PATTERN.exec(value || '');
  if (!match) {
    return null;
  }
  const date = new Date(
      Number(match[1]), Number(match[2]) - 1, Number(match[3]));
  return toIsoDate(date) === value ? date : null;
}

/**
 * Returns today's local date in ISO format (YYYY-MM-DD).
 *
 * @return {string} Today's ISO date.
 */
function getTodayIso() {
  return toIsoDate(new Date());
}

/**
 * Adds a number of calendar days to an ISO date string.
 *
 * @param {string} isoDate Base ISO date.
 * @param {number} days Number of days to add.
 * @return {string} Resulting ISO date.
 */
function addDaysToIso(isoDate, days) {
  const date = parseIsoDate(isoDate);
  date.setDate(date.getDate() + days);
  return toIsoDate(date);
}

/**
 * Counts the number of nights between two ISO dates.
 *
 * @param {string} checkIn Check-in ISO date.
 * @param {string} checkOut Check-out ISO date.
 * @return {number} Number of nights, or 0 if dates are invalid.
 */
function countNights(checkIn, checkOut) {
  const start = parseIsoDate(checkIn);
  const end = parseIsoDate(checkOut);
  if (!start || !end) {
    return 0;
  }
  return Math.round((end.getTime() - start.getTime()) / MS_PER_DAY);
}

/**
 * Formats an ISO date into a human-readable Spanish short date.
 *
 * @param {string} isoDate ISO date string.
 * @return {string} Formatted date or em-dash if invalid.
 */
function formatDisplayDate(isoDate) {
  const date = parseIsoDate(isoDate);
  if (!date) {
    return '—';
  }
  return `${WEEKDAYS_SHORT[date.getDay()]}, ${date.getDate()} `
    + `${MONTHS_SHORT[date.getMonth()]} ${date.getFullYear()}`;
}

/**
 * Formats a count with singular or plural Spanish label.
 *
 * @param {number} count Quantity.
 * @param {string} singular Singular noun.
 * @param {string} plural Plural noun.
 * @return {string} Formatted count string.
 */
function formatCount(count, singular, plural) {
  return `${count} ${count === 1 ? singular : plural}`;
}

/**
 * Formats adults and children guest counts into a readable summary.
 *
 * @param {number} adults Number of adults.
 * @param {number} children Number of children.
 * @return {string} Formatted guest summary.
 */
function formatGuests(adults, children) {
  const adultsText = formatCount(adults, 'adulto', 'adultos');
  if (children > 0) {
    return `${adultsText}, ${formatCount(children, 'niño', 'niños')}`;
  }
  return adultsText;
}

/**
 * Reads stored reservations from localStorage.
 *
 * @return {Array<Object>} List of stored reservation objects.
 */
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

/**
 * Persists reservations array to localStorage.
 *
 * @param {Array<Object>} reservations Reservation objects to store.
 */
function saveStoredReservations(reservations) {
  window.localStorage.setItem(
      RESERVATIONS_STORAGE_KEY, JSON.stringify(reservations));
}

/**
 * Checks whether a room has no overlapping reservations in the given range.
 *
 * @param {string} roomId Room identifier.
 * @param {string} checkIn Check-in ISO date.
 * @param {string} checkOut Check-out ISO date.
 * @return {boolean} True if the room is available for the entire interval.
 */
function isRoomAvailable(roomId, checkIn, checkOut) {
  return !getStoredReservations().some((reservation) =>
    reservation.roomId === roomId
      && reservation.checkIn < checkOut
      && checkIn < reservation.checkOut);
}

/**
 * Filters the room catalog by guest capacity and date availability.
 *
 * @param {string} checkIn Check-in ISO date.
 * @param {string} checkOut Check-out ISO date.
 * @param {number} totalGuests Total number of guests (adults + children).
 * @return {Array<Object>} Available rooms matching the criteria.
 */
function getAvailableRooms(checkIn, checkOut, totalGuests) {
  return ROOMS.filter((room) =>
    room.capacity >= totalGuests
      && isRoomAvailable(room.id, checkIn, checkOut));
}

/**
 * Validates a selected room identifier.
 *
 * @param {string} roomId Room identifier.
 * @return {string} Error message or empty string if valid.
 */
function validateRoom(roomId) {
  if (!roomId) {
    return 'Selecciona una habitación.';
  }
  if (!getRoomById(roomId)) {
    return 'La habitación seleccionada no es válida.';
  }
  return '';
}

/**
 * Validates a check-in ISO date against today's date.
 *
 * @param {string} checkIn Check-in ISO date.
 * @return {string} Error message or empty string if valid.
 */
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

/**
 * Validates a check-out ISO date against check-in and maximum stay nights.
 *
 * @param {string} checkIn Check-in ISO date.
 * @param {string} checkOut Check-out ISO date.
 * @return {string} Error message or empty string if valid.
 */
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

/**
 * Validates an integer guest count input string.
 *
 * @param {string} value Raw input value.
 * @param {number} min Minimum allowed integer.
 * @param {string} emptyMessage Message when required input is empty.
 * @param {string} invalidMessage Message when value is not an integer >= min.
 * @return {string} Error message or empty string if valid.
 */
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

/**
 * Validates that total guests do not exceed the selected room's capacity.
 *
 * @param {string} roomId Room identifier.
 * @param {number} adults Number of adults.
 * @param {number} children Number of children.
 * @return {string} Error message or empty string if valid.
 */
function validateCapacity(roomId, adults, children) {
  const room = getRoomById(roomId);
  if (room && adults + children > room.capacity) {
    return `La ${room.name} admite máximo `
      + `${formatCount(room.capacity, 'huésped', 'huéspedes')}.`;
  }
  return '';
}

/**
 * Builds URLSearchParams for search and reservation navigation.
 *
 * @param {{
 *   room?: string,
 *   checkin?: string,
 *   checkout?: string,
 *   adults?: number|string,
 *   children?: number|string
 * }} criteria Search and optional room selection parameters.
 * @return {URLSearchParams} Populated URLSearchParams instance.
 */
function buildSearchParams(criteria) {
  const params = new URLSearchParams();
  if (criteria.room) {
    params.set('room', criteria.room);
  }
  if (criteria.checkin) {
    params.set('checkin', criteria.checkin);
  }
  if (criteria.checkout) {
    params.set('checkout', criteria.checkout);
  }
  if (criteria.adults !== undefined && criteria.adults !== null
      && String(criteria.adults).trim() !== '') {
    params.set('adults', String(criteria.adults));
  }
  if (criteria.children !== undefined && criteria.children !== null
      && String(criteria.children).trim() !== '') {
    params.set('children', String(criteria.children));
  }
  return params;
}

/**
 * Builds the availability results page URL with encoded search parameters.
 *
 * @param {{
 *   checkin: string,
 *   checkout: string,
 *   adults: number,
 *   children: number
 * }} criteria Validated search parameters.
 * @return {string} Relative URL to availability.html with query string.
 */
function buildAvailabilityUrl(criteria) {
  const params = buildSearchParams(criteria);
  return `availability.html?${params.toString()}`;
}

/**
 * Builds the index page URL to modify a previous availability search.
 *
 * @param {{
 *   checkin?: string,
 *   checkout?: string,
 *   adults?: number|string,
 *   children?: number|string
 * }} [criteria] Previous search parameters to preserve.
 * @return {string} Relative URL to index.html#book with optional query string.
 */
function buildModifySearchUrl(criteria) {
  if (!criteria) {
    return 'index.html#book';
  }
  const params = buildSearchParams(criteria);
  const query = params.toString();
  return query ? `index.html?${query}#book` : 'index.html#book';
}

/**
 * Builds the reservations page URL with encoded search query parameters.
 *
 * @param {{
 *   room: string,
 *   checkin: string,
 *   checkout: string,
 *   adults: number,
 *   children: number
 * }} criteria Search and room selection parameters.
 * @return {string} Relative URL to reservations.html with query and hash.
 */
function buildReservationUrl(criteria) {
  const params = buildSearchParams(criteria);
  return `reservations.html?${params.toString()}#nueva-reserva`;
}

window.JetlagRooms = {
  MAX_NIGHTS,
  RESERVATIONS_STORAGE_KEY,
  ROOM_IMAGE_PATH,
  ROOMS,
  addDaysToIso,
  buildAvailabilityUrl,
  buildModifySearchUrl,
  buildReservationUrl,
  countNights,
  formatCount,
  formatDisplayDate,
  formatGuests,
  getAvailableRooms,
  getRoomById,
  getStoredReservations,
  getTodayIso,
  isRoomAvailable,
  padTwoDigits,
  parseIsoDate,
  saveStoredReservations,
  toIsoDate,
  validateCapacity,
  validateCheckIn,
  validateCheckOut,
  validateGuestCount,
  validateRoom,
};
