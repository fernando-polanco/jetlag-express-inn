(() => {
  'use strict';

  const BOOKING_EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  const TAB_HASHES = {form: '#nueva-reserva', history: '#mis-reservas'};

  const {
    MAX_NIGHTS,
    addDaysToIso,
    countNights,
    formatCount,
    formatDisplayDate,
    formatGuests,
    getTodayIso,
    parseIsoDate,
    validateCheckIn,
    validateCheckOut,
    validateGuestCount,
  } = window.JetlagRooms;

  /**
   * Formats a MySQL datetime string into a readable Spanish timestamp.
   *
   * @param {string} dateTimeStr Timestamp string.
   * @return {string} Formatted timestamp or em-dash.
   */
  function formatCreatedAt(dateTimeStr) {
    if (!dateTimeStr || typeof dateTimeStr !== 'string') {
      return '—';
    }
    const normalized = dateTimeStr.includes('T')
      ? dateTimeStr : dateTimeStr.replace(' ', 'T');
    const date = new Date(normalized);
    if (Number.isNaN(date.getTime())) {
      return dateTimeStr;
    }
    return new Intl.DateTimeFormat('es-MX', {
      dateStyle: 'medium',
      timeStyle: 'short',
    }).format(date);
  }

  /**
   * Sets or clears an inline error message on a form field.
   *
   * @param {HTMLElement} inputEl Target input or select element.
   * @param {string} errorId ID of the error message element.
   * @param {string} message Error message, or empty string to clear.
   */
  function setFieldError(inputEl, errorId, message) {
    const errorEl = document.getElementById(errorId);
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
   * Shows a feedback banner with success or error styling.
   *
   * @param {HTMLElement|null} el Feedback container.
   * @param {string} message Message text.
   * @param {'error'|'success'} type Banner variant.
   */
  function showFeedback(el, message, type) {
    if (!el) {
      return;
    }
    el.textContent = message;
    el.classList.remove('is-error', 'is-success');
    el.classList.add(type === 'success' ? 'is-success' : 'is-error');
    el.hidden = false;
  }

  /**
   * Hides and clears a feedback banner.
   *
   * @param {HTMLElement|null} el Feedback container.
   */
  function clearFeedback(el) {
    if (!el) {
      return;
    }
    el.hidden = true;
    el.textContent = '';
    el.classList.remove('is-error', 'is-success');
  }

  /**
   * Initializes tab switching between "Nueva reserva" and "Mis reservas".
   */
  function initBookingTabs() {
    const newTab = document.getElementById('tab-new-reservation');
    const historyTab = document.getElementById('tab-my-reservations');
    const newPanel = document.getElementById('new-reservation-panel');
    const historyPanel = document.getElementById('my-reservations-panel');
    const goNewBtn = document.getElementById('go-new-reservation-btn');

    if (!newTab || !historyTab || !newPanel || !historyPanel) {
      return;
    }

    function activateTab(mode, updateHash = true) {
      const isHistory = mode === 'history';
      newTab.classList.toggle('is-active', !isHistory);
      newTab.setAttribute('aria-selected', String(!isHistory));
      newPanel.hidden = isHistory;

      historyTab.classList.toggle('is-active', isHistory);
      historyTab.setAttribute('aria-selected', String(isHistory));
      historyPanel.hidden = !isHistory;

      if (updateHash) {
        const targetHash = isHistory ? TAB_HASHES.history : TAB_HASHES.form;
        if (window.location.hash !== targetHash) {
          history.replaceState(null, '', targetHash);
        }
      }
    }

    function syncFromHash() {
      if (window.location.hash === TAB_HASHES.history) {
        activateTab('history', false);
      } else {
        activateTab('form', false);
      }
    }

    newTab.addEventListener('click', () => activateTab('form'));
    historyTab.addEventListener('click', () => activateTab('history'));
    if (goNewBtn) {
      goNewBtn.addEventListener('click', () => activateTab('form'));
    }

    document.querySelectorAll('a[href*="#mis-reservas"]').forEach((link) => {
      link.addEventListener('click', () => activateTab('history'));
    });
    document.querySelectorAll('a[href*="#nueva-reserva"]').forEach((link) => {
      link.addEventListener('click', () => activateTab('form'));
    });

    window.addEventListener('hashchange', syncFromHash);
    syncFromHash();
  }

  /**
   * Builds a reservation card DOM fragment from real backend data.
   *
   * @param {HTMLTemplateElement} template Card template element.
   * @param {Object} reservation Reservation object returned by the backend.
   * @return {DocumentFragment} Populated card fragment.
   */
  function buildReservationCard(template, reservation) {
    const fragment = template.content.cloneNode(true);

    function setField(name, text) {
      const target = fragment.querySelector(`[data-field="${name}"]`);
      if (target) {
        target.textContent = text;
      }
    }

    const image = fragment.querySelector('[data-field="image"]');
    if (image) {
      image.src = reservation.image_url;
      image.alt = `Vista de ${reservation.room_name}`;
    }

    setField('room', reservation.room_name);
    setField('room-type', reservation.room_type_name);
    setField('code', reservation.code);
    setField('check-in', formatDisplayDate(reservation.check_in));
    setField('check-out', formatDisplayDate(reservation.check_out));
    setField('nights', formatCount(reservation.nights, 'noche', 'noches'));
    setField('guests', formatGuests(reservation.adults, reservation.children));
    setField('created-at', formatCreatedAt(reservation.created_at));
    setField('email', reservation.contact_email);

    const badge = fragment.querySelector('[data-field="status"]');
    if (badge) {
      badge.textContent = reservation.status_label;
      badge.classList.add(`is-${reservation.status}`);
    }

    const downloadBtn = fragment.querySelector(
        '[data-action="download-voucher"]');
    if (downloadBtn) {
      downloadBtn.href = reservation.voucher_url;
      downloadBtn.setAttribute(
          'aria-label',
          `Descargar comprobante de la reserva ${reservation.code}`);
    }

    const cancelBtn = fragment.querySelector(
        '[data-action="cancel-reservation"]');
    if (cancelBtn) {
      cancelBtn.hidden = !reservation.can_cancel;
      cancelBtn.dataset.reservationCode = reservation.code;
      cancelBtn.setAttribute(
          'aria-label',
          `Cancelar la reserva ${reservation.code}`);
    }

    const card = fragment.querySelector('.reservation-card');
    if (card) {
      card.classList.toggle(
          'is-past',
          reservation.status === 'completed'
          || reservation.status === 'cancelled');
    }

    return fragment;
  }

  document.addEventListener('DOMContentLoaded', () => {
    const section = document.querySelector('.reservations-section');
    const form = document.getElementById('reservation-form');
    const confirmationEl = document.getElementById('reservation-confirmation');
    const feedbackEl = document.getElementById('reservation-feedback');
    const submitBtn = document.getElementById('reservation-submit-btn');
    const roomSelect = document.getElementById('reservation-room');
    const checkInInput = document.getElementById('reservation-check-in');
    const checkOutInput = document.getElementById('reservation-check-out');
    const adultsInput = document.getElementById('reservation-adults');
    const childrenInput = document.getElementById('reservation-children');
    const emailInput = document.getElementById('reservation-email');
    const guestsHint = document.getElementById('reservation-guests-hint');
    const newReservationBtn = document.getElementById('new-reservation-btn');

    const summaryEmpty = document.getElementById('summary-empty');
    const summaryRoomCard = document.getElementById('summary-room-card');
    const summaryRoomImage = document.getElementById('summary-room-image');
    const summaryRoomName = document.getElementById('summary-room-name');
    const summaryRoomDescription = document.getElementById(
        'summary-room-description');
    const summaryCheckIn = document.getElementById('summary-check-in');
    const summaryCheckOut = document.getElementById('summary-check-out');
    const summaryNights = document.getElementById('summary-nights');
    const summaryGuests = document.getElementById('summary-guests');
    const summaryCapacity = document.getElementById('summary-capacity');

    const historyPanel = document.getElementById('my-reservations-panel');
    const historyFeedback = document.getElementById('reservations-feedback');
    const loadingEl = document.getElementById('reservations-loading');
    const errorEl = document.getElementById('reservations-error');
    const errorMsgEl = document.getElementById('reservations-error-message');
    const retryBtn = document.getElementById('reservations-retry-btn');
    const emptyState = document.getElementById('reservations-empty');
    const upcomingGroup = document.getElementById('upcoming-group');
    const upcomingList = document.getElementById('upcoming-list');
    const pastGroup = document.getElementById('past-group');
    const pastList = document.getElementById('past-list');
    const countEl = document.getElementById('reservations-count');
    const cardTemplate = document.getElementById('reservation-card-template');

    if (!section || !form || !roomSelect || !checkInInput || !checkOutInput
        || !adultsInput || !childrenInput || !emailInput) {
      return;
    }

    const createUrl = section.dataset.createUrl
      || 'actions/reservation-create.php';
    const listUrl = section.dataset.listUrl || 'actions/reservation-list.php';
    const cancelUrl = section.dataset.cancelUrl
      || 'actions/reservation-cancel.php';
    const csrfInput = form.querySelector('input[name="csrf_token"]');
    const csrfToken = csrfInput ? csrfInput.value : '';
    const defaultGuestEmail = emailInput.value;

    function getSelectedRoomMeta() {
      const option = roomSelect.options[roomSelect.selectedIndex];
      if (!option || !option.value) {
        return null;
      }
      return {
        id: option.value,
        name: option.textContent.trim(),
        slug: option.dataset.slug || '',
        type: option.dataset.type || '',
        capacity: Number(option.dataset.capacity || 0),
        description: option.dataset.description || '',
        image: option.dataset.image || '',
      };
    }

    function readGuests() {
      const adultsParsed = Number(adultsInput.value);
      const childrenRaw = childrenInput.value.trim();
      const childrenParsed = childrenRaw === '' ? 0 : Number(childrenRaw);
      return {
        adults: Number.isInteger(adultsParsed) ? adultsParsed : 0,
        children: Number.isInteger(childrenParsed) ? childrenParsed : 0,
      };
    }

    function updateDateLimits() {
      const today = getTodayIso();
      checkInInput.min = today;
      const minCheckOut = parseIsoDate(checkInInput.value)
        ? addDaysToIso(checkInInput.value, 1)
        : addDaysToIso(today, 1);
      checkOutInput.min = minCheckOut;
    }

    function updateSummary() {
      const room = getSelectedRoomMeta();
      const checkIn = checkInInput.value;
      const checkOut = checkOutInput.value;
      const nights = countNights(checkIn, checkOut);
      const {adults, children} = readGuests();

      summaryEmpty.hidden = Boolean(room);
      summaryRoomCard.hidden = !room;

      if (room) {
        summaryRoomImage.src = room.image;
        summaryRoomImage.alt = `Vista de ${room.name}`;
        summaryRoomName.textContent = room.name;
        summaryRoomDescription.textContent = room.description;
        summaryCapacity.textContent = formatCount(
            room.capacity, 'huésped', 'huéspedes');
        guestsHint.textContent = `Capacidad máxima para esta habitación: `
          + `${formatCount(room.capacity, 'huésped', 'huéspedes')}.`;
      } else {
        summaryCapacity.textContent = '—';
        guestsHint.textContent =
          'Selecciona una habitación para conocer su capacidad máxima.';
      }

      summaryCheckIn.textContent = formatDisplayDate(checkIn);
      summaryCheckOut.textContent = formatDisplayDate(checkOut);
      summaryNights.textContent = nights > 0 && nights <= MAX_NIGHTS
        ? formatCount(nights, 'noche', 'noches') : '—';
      summaryGuests.textContent = adults >= 1 && children >= 0
        ? formatGuests(adults, children) : '—';
    }

    function applyQueryPrefill() {
      const params = new URLSearchParams(window.location.search);
      const roomParam = (params.get('room') || '').trim();
      if (roomParam) {
        const match = Array.from(roomSelect.options).find(
            (opt) => opt.value === roomParam || opt.dataset.slug === roomParam);
        if (match) {
          roomSelect.value = match.value;
        }
      }

      const today = getTodayIso();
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

    function showConfirmation(reservation, emailSent = false, serverMessage = '') {
      document.getElementById('confirmation-message').textContent =
        serverMessage
        || `Tu solicitud para ${reservation.room_name} fue registrada con `
        + 'disponibilidad confirmada.';
      document.getElementById('confirmation-code').textContent =
        reservation.code;
      document.getElementById('confirmation-room').textContent =
        `${reservation.room_name} (${reservation.room_type_name})`;
      document.getElementById('confirmation-check-in').textContent =
        formatDisplayDate(reservation.check_in);
      document.getElementById('confirmation-check-out').textContent =
        formatDisplayDate(reservation.check_out);
      document.getElementById('confirmation-guests').textContent =
        formatGuests(reservation.adults, reservation.children);
      document.getElementById('confirmation-email').textContent =
        reservation.contact_email;
      document.getElementById('confirmation-subject').textContent =
        `Reserva ${reservation.code} (${reservation.status_label})`;
      const emailStatusEl = document.getElementById(
          'confirmation-email-status');
      if (emailStatusEl) {
        emailStatusEl.textContent = emailSent
          ? `Confirmación enviada a ${reservation.contact_email}.`
          : 'No se pudo enviar el correo en este momento; tu reserva sigue '
            + 'confirmada y puedes descargar tu comprobante.';
      }
      document.getElementById('confirmation-body').textContent =
        `Estancia del ${formatDisplayDate(reservation.check_in)} al `
        + `${formatDisplayDate(reservation.check_out)} (`
        + `${formatCount(reservation.nights, 'noche', 'noches')}) para `
        + `${formatGuests(reservation.adults, reservation.children)}.`;

      const downloadBtn = document.getElementById(
          'download-confirmation-voucher-btn');
      if (downloadBtn) {
        downloadBtn.href = reservation.voucher_url;
      }

      form.hidden = true;
      confirmationEl.hidden = false;
      document.getElementById('confirmation-title').focus();
    }

    function resetForm() {
      form.reset();
      emailInput.value = defaultGuestEmail;
      clearFeedback(feedbackEl);
      [
        [roomSelect, 'reservation-room-error'],
        [checkInInput, 'reservation-check-in-error'],
        [checkOutInput, 'reservation-check-out-error'],
        [adultsInput, 'reservation-adults-error'],
        [childrenInput, 'reservation-children-error'],
        [emailInput, 'reservation-email-error'],
      ].forEach(([field, errId]) => setFieldError(field, errId, ''));
      confirmationEl.hidden = true;
      form.hidden = false;
      updateDateLimits();
      updateSummary();
    }

    function showHistoryState(stateName) {
      if (loadingEl) {
        loadingEl.hidden = stateName !== 'loading';
      }
      if (errorEl) {
        errorEl.hidden = stateName !== 'error';
      }
      if (emptyState) {
        emptyState.hidden = stateName !== 'empty';
      }
      if (stateName !== 'list') {
        if (upcomingGroup) {
          upcomingGroup.hidden = true;
        }
        if (pastGroup) {
          pastGroup.hidden = true;
        }
      }
    }

    async function loadReservations() {
      if (!cardTemplate || !upcomingList || !pastList) {
        return;
      }
      showHistoryState('loading');
      if (countEl) {
        countEl.textContent = '';
      }

      try {
        const response = await fetch(listUrl, {
          method: 'GET',
          headers: {Accept: 'application/json'},
          cache: 'no-store',
        });

        if (response.status === 401) {
          window.location.href = 'login.php?redirect='
            + encodeURIComponent('/reservations.php#mis-reservas');
          return;
        }

        const payload = await response.json();
        if (!response.ok || !payload.ok) {
          if (errorMsgEl && payload && payload.error) {
            errorMsgEl.textContent = payload.error;
          }
          showHistoryState('error');
          return;
        }

        const reservations = Array.isArray(payload.reservations)
          ? payload.reservations : [];

        if (reservations.length === 0) {
          upcomingList.replaceChildren();
          pastList.replaceChildren();
          showHistoryState('empty');
          return;
        }

        const upcoming = reservations.filter(
            (item) => item.status === 'confirmed');
        const past = reservations.filter(
            (item) => item.status !== 'confirmed');

        upcomingList.replaceChildren(
            ...upcoming.map((item) => buildReservationCard(cardTemplate, item)));
        pastList.replaceChildren(
            ...past.map((item) => buildReservationCard(cardTemplate, item)));

        if (upcomingGroup) {
          upcomingGroup.hidden = upcoming.length === 0;
        }
        if (pastGroup) {
          pastGroup.hidden = past.length === 0;
        }
        if (countEl) {
          countEl.textContent = `Tienes ${formatCount(
              reservations.length, 'reserva', 'reservas')} `
            + `registrada${reservations.length === 1 ? '' : 's'}.`;
        }
        showHistoryState('list');
      } catch (error) {
        if (errorMsgEl) {
          errorMsgEl.textContent =
            'No se pudo conectar con el servidor para consultar tus reservas.';
        }
        showHistoryState('error');
      }
    }

    async function handleCancelReservation(button) {
      const code = button.dataset.reservationCode || '';
      if (!code) {
        return;
      }
      if (!window.confirm(
          `¿Seguro que deseas cancelar la reserva ${code}? Esta acción no se puede deshacer.`)) {
        return;
      }

      clearFeedback(historyFeedback);
      button.disabled = true;

      try {
        const body = new URLSearchParams({
          csrf_token: csrfToken,
          code,
        });
        const response = await fetch(cancelUrl, {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body,
        });

        if (response.status === 401) {
          window.location.href = 'login.php?redirect='
            + encodeURIComponent('/reservations.php#mis-reservas');
          return;
        }

        const payload = await response.json();
        if (!response.ok || !payload.ok) {
          showFeedback(
              historyFeedback,
              (payload && payload.error)
                || 'No fue posible cancelar la reserva.',
              'error');
          button.disabled = false;
          return;
        }

        showFeedback(
            historyFeedback,
            payload.message || `Reserva ${code} cancelada.`,
            'success');
        await loadReservations();
      } catch (error) {
        showFeedback(
            historyFeedback,
            'No se pudo conectar con el servidor para cancelar la reserva.',
            'error');
        button.disabled = false;
      }
    }

    const fieldMap = [
      [roomSelect, 'reservation-room-error'],
      [checkInInput, 'reservation-check-in-error'],
      [checkOutInput, 'reservation-check-out-error'],
      [adultsInput, 'reservation-adults-error'],
      [childrenInput, 'reservation-children-error'],
      [emailInput, 'reservation-email-error'],
    ];

    fieldMap.forEach(([field, errorId]) => {
      const eventName = field.tagName === 'SELECT' ? 'change' : 'input';
      field.addEventListener(eventName, () => {
        setFieldError(field, errorId, '');
        clearFeedback(feedbackEl);
        if (field === checkInInput) {
          setFieldError(checkOutInput, 'reservation-check-out-error', '');
          updateDateLimits();
        }
        updateSummary();
      });
    });

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      clearFeedback(feedbackEl);

      const room = getSelectedRoomMeta();
      const checkIn = checkInInput.value;
      const checkOut = checkOutInput.value;
      const {adults, children} = readGuests();
      const email = emailInput.value.trim();

      let capacityError = '';
      if (room && adults >= 1 && children >= 0
          && adults + children > room.capacity) {
        capacityError = `La habitación admite máximo `
          + `${formatCount(room.capacity, 'huésped', 'huéspedes')}.`;
      }

      const clientErrors = [
        [roomSelect, 'reservation-room-error',
          room ? '' : 'Selecciona una habitación.'],
        [checkInInput, 'reservation-check-in-error',
          validateCheckIn(checkIn)],
        [checkOutInput, 'reservation-check-out-error',
          validateCheckOut(checkIn, checkOut)],
        [adultsInput, 'reservation-adults-error',
          validateGuestCount(
              adultsInput.value, 1,
              'Indica el número de adultos.',
              'Debe haber al menos 1 adulto (número entero).')
          || capacityError],
        [childrenInput, 'reservation-children-error',
          validateGuestCount(
              childrenInput.value, 0, '',
              'El número de niños debe ser un entero de 0 o más.')],
        [emailInput, 'reservation-email-error',
          !email ? 'Ingresa un correo electrónico de contacto.'
            : (BOOKING_EMAIL_PATTERN.test(email)
              ? '' : 'El formato del correo no es válido.')],
      ];

      let firstInvalid = null;
      clientErrors.forEach(([field, errorId, message]) => {
        setFieldError(field, errorId, message);
        if (message && firstInvalid === null) {
          firstInvalid = field;
        }
      });

      if (firstInvalid !== null) {
        showFeedback(
            feedbackEl,
            'Revisa los campos marcados antes de enviar tu reserva.',
            'error');
        firstInvalid.focus();
        return;
      }

      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'PROCESANDO...';
      }

      try {
        const formData = new FormData(form);
        const response = await fetch(createUrl, {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: formData,
        });

        if (response.status === 401) {
          window.location.href = 'login.php?redirect='
            + encodeURIComponent('/reservations.php#nueva-reserva');
          return;
        }

        const payload = await response.json();
        if (!response.ok || !payload.ok) {
          const serverErrors = payload && payload.errors ? payload.errors : {};
          const serverFieldMap = {
            room_id: [roomSelect, 'reservation-room-error'],
            checkin: [checkInInput, 'reservation-check-in-error'],
            checkout: [checkOutInput, 'reservation-check-out-error'],
            adults: [adultsInput, 'reservation-adults-error'],
            children: [childrenInput, 'reservation-children-error'],
            contact_email: [emailInput, 'reservation-email-error'],
          };
          Object.entries(serverErrors).forEach(([key, msg]) => {
            if (serverFieldMap[key]) {
              setFieldError(
                  serverFieldMap[key][0], serverFieldMap[key][1], msg);
            }
          });
          showFeedback(
              feedbackEl,
              (payload && payload.error)
                || 'No fue posible registrar la reserva.',
              'error');
          return;
        }

        showConfirmation(
            payload.reservation,
            payload.email_sent === true,
            payload.message || '');
        await loadReservations();
      } catch (error) {
        showFeedback(
            feedbackEl,
            'No se pudo conectar con el servidor para registrar tu reserva.',
            'error');
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = 'SOLICITAR RESERVA';
        }
      }
    });

    if (newReservationBtn) {
      newReservationBtn.addEventListener('click', resetForm);
    }

    if (retryBtn) {
      retryBtn.addEventListener('click', loadReservations);
    }

    if (historyPanel) {
      historyPanel.addEventListener('click', (event) => {
        const cancelBtn = event.target.closest(
            '[data-action="cancel-reservation"]');
        if (cancelBtn) {
          handleCancelReservation(cancelBtn);
        }
      });
    }

    initBookingTabs();
    applyQueryPrefill();
    updateDateLimits();
    updateSummary();
    loadReservations();
  });
})();
