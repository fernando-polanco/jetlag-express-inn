'use strict';

const MS_PER_DAY = 86400000;
const MAX_NIGHTS = 30;
const ISO_DATE_PATTERN = /^(\d{4})-(\d{2})-(\d{2})$/;
const WEEKDAYS_SHORT = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
const MONTHS_SHORT = [
  'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov',
  'dic',
];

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
 * @return {string} Relative URL to availability.php with query string.
 */
function buildAvailabilityUrl(criteria) {
  const params = buildSearchParams(criteria);
  return `availability.php?${params.toString()}`;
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
 * @return {string} Relative URL to index.php#book with optional query string.
 */
function buildModifySearchUrl(criteria) {
  if (!criteria) {
    return 'index.php#book';
  }
  const params = buildSearchParams(criteria);
  const query = params.toString();
  return query ? `index.php?${query}#book` : 'index.php#book';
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
 * @return {string} Relative URL to reservations.php with query and hash.
 */
function buildReservationUrl(criteria) {
  const params = buildSearchParams(criteria);
  return `reservations.php?${params.toString()}#nueva-reserva`;
}

window.JetlagRooms = {
  MAX_NIGHTS,
  addDaysToIso,
  buildAvailabilityUrl,
  buildModifySearchUrl,
  buildReservationUrl,
  countNights,
  formatCount,
  formatDisplayDate,
  formatGuests,
  getTodayIso,
  padTwoDigits,
  parseIsoDate,
  validateCheckIn,
  validateCheckOut,
  validateGuestCount,
};
