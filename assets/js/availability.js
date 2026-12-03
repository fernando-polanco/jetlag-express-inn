'use strict';

const AVAILABILITY_LOGIN_URL = 'login.html';

/**
 * Resolves the navigation target when selecting an available room, routing
 * unauthenticated visitors through login.html with the full search query.
 *
 * @param {string} reservationTarget Relative reservations.html URL with query.
 * @return {string} Final relative URL for navigation.
 */
function resolveRoomSelectionHref(reservationTarget) {
  const session = window.JetlagAuth
    ? window.JetlagAuth.getActiveSession() : null;
  if (session) {
    return reservationTarget;
  }
  return `${AVAILABILITY_LOGIN_URL}?redirect=`
    + `${encodeURIComponent(reservationTarget)}`;
}

/**
 * Builds an availability result card DOM fragment from the template.
 *
 * @param {HTMLTemplateElement} template Card template element.
 * @param {Object} room Room catalog entry.
 * @param {{
 *   checkin: string,
 *   checkout: string,
 *   nights: number,
 *   adults: number,
 *   children: number
 * }} criteria Validated search criteria.
 * @return {DocumentFragment} Populated card fragment.
 */
function buildAvailabilityCard(template, room, criteria) {
  const roomsApi = window.JetlagRooms;
  const fragment = template.content.cloneNode(true);

  const image = fragment.querySelector('[data-field="image"]');
  image.src = `${roomsApi.ROOM_IMAGE_PATH}${room.image}`;
  image.alt = `Vista de ${room.name}`;

  fragment.querySelector('[data-field="name"]').textContent = room.name;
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
    room: room.id,
    checkin: criteria.checkin,
    checkout: criteria.checkout,
    adults: criteria.adults,
    children: criteria.children,
  });

  const bookLink = fragment.querySelector('[data-field="book-link"]');
  bookLink.href = resolveRoomSelectionHref(targetUrl);
  bookLink.addEventListener('click', (event) => {
    event.preventDefault();
    window.location.href = resolveRoomSelectionHref(targetUrl);
  });

  return fragment;
}

/**
 * Initializes the independent availability results page.
 */
function initAvailabilityPage() {
  const roomsApi = window.JetlagRooms;
  const criteriaBar = document.getElementById('availability-criteria-bar');
  const resultsCountEl = document.getElementById('availability-results-count');
  const loadingEl = document.getElementById('availability-loading');
  const missingEl = document.getElementById('availability-missing');
  const invalidEl = document.getElementById('availability-invalid');
  const invalidListEl = document.getElementById('availability-invalid-list');
  const errorEl = document.getElementById('availability-error');
  const emptyEl = document.getElementById('availability-empty');
  const listEl = document.getElementById('availability-list');
  const cardTemplate = document.getElementById('availability-card-template');
  const modifyLink = document.getElementById('modify-search-link');
  const invalidModifyLink = document.getElementById('invalid-modify-link');
  const emptyModifyLink = document.getElementById('empty-modify-link');
  const retryBtn = document.getElementById('availability-retry-btn');

  if (!loadingEl || !missingEl || !invalidEl || !errorEl || !emptyEl
      || !listEl || !cardTemplate) {
    return;
  }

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
   * Parses query parameters, validates criteria, and renders results or states.
   */
  function evaluateAvailability() {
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

    if (!rawCheckIn || !rawCheckOut || !rawAdults) {
      const missingErrors = [];
      if (!rawCheckIn) {
        missingErrors.push('Falta la fecha de llegada (checkin).');
      }
      if (!rawCheckOut) {
        missingErrors.push('Falta la fecha de salida (checkout).');
      }
      if (!rawAdults) {
        missingErrors.push('Falta el número de adultos (adults).');
      }
      renderInvalidState(missingErrors, {
        checkin: rawCheckIn,
        checkout: rawCheckOut,
        adults: rawAdults,
        children: rawChildren,
      });
      return;
    }

    const validationErrors = [
      roomsApi.validateCheckIn(rawCheckIn),
      roomsApi.validateCheckOut(rawCheckIn, rawCheckOut),
      roomsApi.validateGuestCount(
          rawAdults, 1,
          'Indica el número de adultos.',
          'Debe haber al menos 1 adulto (número entero).'),
      roomsApi.validateGuestCount(
          rawChildren, 0, '',
          'El número de niños debe ser un entero de 0 o más.'),
    ].filter(Boolean);

    if (validationErrors.length > 0) {
      renderInvalidState(validationErrors, {
        checkin: rawCheckIn,
        checkout: rawCheckOut,
        adults: rawAdults,
        children: rawChildren,
      });
      return;
    }

    const adults = Number(rawAdults);
    const children = rawChildren === '' ? 0 : Number(rawChildren);
    const nights = roomsApi.countNights(rawCheckIn, rawCheckOut);
    const criteria = {
      checkin: rawCheckIn,
      checkout: rawCheckOut,
      nights,
      adults,
      children,
    };

    let availableRooms = [];
    try {
      availableRooms = roomsApi.getAvailableRooms(
          rawCheckIn, rawCheckOut, adults + children);
    } catch (error) {
      showOnlyState(errorEl);
      return;
    }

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

    listEl.replaceChildren(...availableRooms.map(
        (room) => buildAvailabilityCard(cardTemplate, room, criteria)));
    showOnlyState(listEl);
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

  if (retryBtn) {
    retryBtn.addEventListener('click', evaluateAvailability);
  }

  evaluateAvailability();
}

document.addEventListener('DOMContentLoaded', initAvailabilityPage);
