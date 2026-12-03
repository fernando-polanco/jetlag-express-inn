'use strict';

/**
 * Sets or clears an inline validation error on a quick-book field.
 *
 * @param {HTMLInputElement} inputEl Target input element.
 * @param {string} message Error message, or empty string to clear.
 */
function setQuickBookFieldError(inputEl, message) {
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

/**
 * Displays the global error banner for the quick-book form.
 *
 * @param {HTMLElement} feedbackEl Feedback container element.
 * @param {string} message Message text to display.
 */
function showQuickBookFeedback(feedbackEl, message) {
  if (!feedbackEl) {
    return;
  }
  feedbackEl.textContent = message;
  feedbackEl.classList.add('is-error');
  feedbackEl.hidden = false;
}

/**
 * Hides and clears the global feedback banner for the quick-book form.
 *
 * @param {HTMLElement} feedbackEl Feedback container element.
 */
function clearQuickBookFeedback(feedbackEl) {
  if (!feedbackEl) {
    return;
  }
  feedbackEl.hidden = true;
  feedbackEl.textContent = '';
  feedbackEl.classList.remove('is-error');
}

/**
 * Initializes the interactive availability search form on index.html.
 * Validates criteria and redirects to availability.html with URL parameters.
 */
function initQuickBookSearch() {
  const roomsApi = window.JetlagRooms;
  const form = document.getElementById('quick-book-form');
  const feedbackEl = document.getElementById('quick-book-feedback');
  const checkInInput = document.getElementById('quick-check-in');
  const checkOutInput = document.getElementById('quick-check-out');
  const adultsInput = document.getElementById('quick-adults');
  const childrenInput = document.getElementById('quick-children');

  if (!roomsApi || !form || !checkInInput || !checkOutInput || !adultsInput
      || !childrenInput) {
    return;
  }

  const fields = [checkInInput, checkOutInput, adultsInput, childrenInput];

  /**
   * Updates minimum selectable dates for check-in and check-out inputs.
   */
  function updateDateLimits() {
    const today = roomsApi.getTodayIso();
    checkInInput.min = today;
    const minCheckOut = roomsApi.parseIsoDate(checkInInput.value)
      ? roomsApi.addDaysToIso(checkInInput.value, 1)
      : roomsApi.addDaysToIso(today, 1);
    checkOutInput.min = minCheckOut;
  }

  /**
   * Prefills search fields from URL query parameters when returning from
   * availability.html ("Modificar búsqueda").
   */
  function applySearchPrefillFromUrl() {
    const params = new URLSearchParams(window.location.search);
    const today = roomsApi.getTodayIso();

    const checkIn = params.get('checkin') || '';
    const checkOut = params.get('checkout') || '';
    if (roomsApi.parseIsoDate(checkIn) && checkIn >= today) {
      checkInInput.value = checkIn;
      if (roomsApi.parseIsoDate(checkOut) && checkOut > checkIn
          && roomsApi.countNights(checkIn, checkOut) <= roomsApi.MAX_NIGHTS) {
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

  fields.forEach((field) => {
    field.addEventListener('input', () => {
      setQuickBookFieldError(field, '');
      clearQuickBookFeedback(feedbackEl);
      if (field === checkInInput) {
        setQuickBookFieldError(checkOutInput, '');
        updateDateLimits();
      }
    });
  });

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearQuickBookFeedback(feedbackEl);

    const checkIn = checkInInput.value;
    const checkOut = checkOutInput.value;
    const errors = new Map([
      [checkInInput, roomsApi.validateCheckIn(checkIn)],
      [checkOutInput, roomsApi.validateCheckOut(checkIn, checkOut)],
      [adultsInput, roomsApi.validateGuestCount(
          adultsInput.value, 1,
          'Indica el número de adultos.',
          'Debe haber al menos 1 adulto (número entero).')],
      [childrenInput, roomsApi.validateGuestCount(
          childrenInput.value, 0, '',
          'El número de niños debe ser un entero de 0 o más.')],
    ]);

    let firstInvalid = null;
    errors.forEach((message, field) => {
      setQuickBookFieldError(field, message);
      if (message && firstInvalid === null) {
        firstInvalid = field;
      }
    });

    if (firstInvalid !== null) {
      showQuickBookFeedback(
          feedbackEl,
          'Revisa los campos marcados antes de consultar disponibilidad.');
      firstInvalid.focus();
      return;
    }

    const adults = Number(adultsInput.value);
    const children = childrenInput.value.trim() === ''
      ? 0 : Number(childrenInput.value);

    window.location.href = roomsApi.buildAvailabilityUrl({
      checkin: checkIn,
      checkout: checkOut,
      adults,
      children,
    });
  });

  applySearchPrefillFromUrl();
  updateDateLimits();
}

document.addEventListener('DOMContentLoaded', initQuickBookSearch);
