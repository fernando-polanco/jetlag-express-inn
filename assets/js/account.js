'use strict';

const ACCOUNT_USERS_STORAGE_KEY = 'jetlag_users';
const ACCOUNT_RESERVATIONS_STORAGE_KEY = 'jetlag_reservations';
const ACCOUNT_LOGIN_URL = 'login.html';
const ACCOUNT_MIN_NAME_LENGTH = 2;
const ACCOUNT_EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const ACCOUNT_PHONE_PATTERN = /^[+\d\s()-]{7,20}$/;
const ALLOWED_IMAGE_MIME_TYPES = ['image/png', 'image/jpeg'];
const ALLOWED_IMAGE_EXTENSIONS = ['.png', '.jpg', '.jpeg'];
const MAX_AVATAR_BYTES = 2 * 1024 * 1024;

/**
 * Reads the simulated list of registered users from localStorage.
 *
 * @return {Array<Object>} Registered user records.
 */
function getUsers() {
  const raw = window.localStorage.getItem(ACCOUNT_USERS_STORAGE_KEY);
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
 * Persists the simulated list of registered users to localStorage.
 *
 * @param {Array<Object>} users User records to store.
 */
function saveUsers(users) {
  window.localStorage.setItem(ACCOUNT_USERS_STORAGE_KEY, JSON.stringify(users));
}

/**
 * Updates stored reservations when the user changes their email address.
 *
 * @param {string} previousEmail Previous normalized email.
 * @param {string} nextEmail New normalized email.
 */
function syncReservationsEmail(previousEmail, nextEmail) {
  if (previousEmail === nextEmail) {
    return;
  }
  const raw = window.localStorage.getItem(ACCOUNT_RESERVATIONS_STORAGE_KEY);
  if (!raw) {
    return;
  }
  try {
    const reservations = JSON.parse(raw);
    if (!Array.isArray(reservations)) {
      return;
    }
    const updated = reservations.map((item) => {
      if (item && typeof item.userEmail === 'string'
          && item.userEmail.toLowerCase() === previousEmail) {
        return {...item, userEmail: nextEmail};
      }
      return item;
    });
    window.localStorage.setItem(
        ACCOUNT_RESERVATIONS_STORAGE_KEY,
        JSON.stringify(updated),
    );
  } catch (error) {
    // Ignore malformed reservation storage during prototype stage.
  }
}

/**
 * Displays or clears a field-level validation error message.
 *
 * @param {HTMLElement|null} inputEl Target form control.
 * @param {string} errorId ID of the error message element.
 * @param {string} message Error text, or empty string to clear.
 */
function setAccountFieldError(inputEl, errorId, message) {
  const errorEl = document.getElementById(errorId);
  if (inputEl) {
    if (message) {
      inputEl.classList.add('is-invalid');
      inputEl.setAttribute('aria-invalid', 'true');
    } else {
      inputEl.classList.remove('is-invalid');
      inputEl.removeAttribute('aria-invalid');
    }
  }
  if (errorEl) {
    errorEl.textContent = message;
  }
}

/**
 * Displays a status banner inside the account form.
 *
 * @param {HTMLElement|null} feedbackEl Feedback container.
 * @param {string} message Message text.
 * @param {'error'|'success'} type Status variant.
 */
function showAccountFeedback(feedbackEl, message, type) {
  if (!feedbackEl) {
    return;
  }
  feedbackEl.textContent = message;
  feedbackEl.classList.remove('is-error', 'is-success');
  feedbackEl.classList.add(type === 'success' ? 'is-success' : 'is-error');
  feedbackEl.hidden = false;
}

/**
 * Hides the account form status banner.
 *
 * @param {HTMLElement|null} feedbackEl Feedback container.
 */
function clearAccountFeedback(feedbackEl) {
  if (!feedbackEl) {
    return;
  }
  feedbackEl.hidden = true;
  feedbackEl.textContent = '';
  feedbackEl.classList.remove('is-error', 'is-success');
}

/**
 * Validates the user's full name.
 *
 * @param {string} value Raw name value.
 * @return {string} Error message or empty string.
 */
function validateAccountName(value) {
  const trimmed = value.trim();
  if (!trimmed) {
    return 'El nombre completo es obligatorio.';
  }
  if (trimmed.length < ACCOUNT_MIN_NAME_LENGTH) {
    return `El nombre debe tener al menos ${ACCOUNT_MIN_NAME_LENGTH} caracteres.`;
  }
  return '';
}

/**
 * Validates the user's email address.
 *
 * @param {string} value Raw email value.
 * @return {string} Error message or empty string.
 */
function validateAccountEmail(value) {
  const trimmed = value.trim();
  if (!trimmed) {
    return 'El correo electrónico es obligatorio.';
  }
  if (!ACCOUNT_EMAIL_PATTERN.test(trimmed)) {
    return 'Ingresa un correo electrónico válido (ej. usuario@dominio.com).';
  }
  return '';
}

/**
 * Validates an optional birth date (must not be in the future).
 *
 * @param {string} value ISO date string (YYYY-MM-DD) or empty.
 * @return {string} Error message or empty string.
 */
function validateBirthDate(value) {
  if (!value) {
    return '';
  }
  const today = new Date();
  const todayIso = [
    today.getFullYear(),
    String(today.getMonth() + 1).padStart(2, '0'),
    String(today.getDate()).padStart(2, '0'),
  ].join('-');

  if (value > todayIso) {
    return 'La fecha de nacimiento no puede ser futura.';
  }
  return '';
}

/**
 * Validates an optional phone number.
 *
 * @param {string} value Raw phone input.
 * @return {string} Error message or empty string.
 */
function validatePhone(value) {
  const trimmed = value.trim();
  if (!trimmed) {
    return '';
  }
  const digitsOnly = trimmed.replace(/\D/g, '');
  if (!ACCOUNT_PHONE_PATTERN.test(trimmed) || digitsOnly.length < 7
      || digitsOnly.length > 15) {
    return 'Ingresa un teléfono válido (7 a 15 dígitos).';
  }
  return '';
}

/**
 * Validates that a selected file is a PNG or JPG image within the size limit.
 *
 * @param {File} file Selected file from input[type="file"].
 * @return {string} Error message or empty string if valid.
 */
function validateAvatarFile(file) {
  if (!file) {
    return 'No se seleccionó ningún archivo.';
  }
  const lowerName = file.name.toLowerCase();
  const hasValidExt = ALLOWED_IMAGE_EXTENSIONS.some(
      (ext) => lowerName.endsWith(ext),
  );
  const hasValidMime = ALLOWED_IMAGE_MIME_TYPES.includes(file.type);

  if (!hasValidExt || !hasValidMime) {
    return 'Formato no permitido. Selecciona una imagen en formato PNG o JPG.';
  }
  if (file.size > MAX_AVATAR_BYTES) {
    return 'La imagen supera el límite de 2 MB. Elige un archivo más ligero.';
  }
  return '';
}

/**
 * Updates the avatar preview UI in the account page.
 *
 * @param {string} avatarDataUrl Data URL of the profile picture or empty string.
 */
function renderAvatarPreview(avatarDataUrl) {
  const previewImg = document.getElementById('account-avatar-img');
  const placeholder = document.getElementById('account-avatar-placeholder');
  const uploadBtn = document.getElementById('avatar-upload-btn');
  const removeBtn = document.getElementById('avatar-remove-btn');

  const hasAvatar = typeof avatarDataUrl === 'string'
    && avatarDataUrl.startsWith('data:image/');

  if (previewImg) {
    previewImg.src = hasAvatar ? avatarDataUrl : '';
    previewImg.hidden = !hasAvatar;
  }
  if (placeholder) {
    placeholder.hidden = hasAvatar;
  }
  if (uploadBtn) {
    uploadBtn.textContent = hasAvatar ? 'Editar foto' : 'Agregar foto';
  }
  if (removeBtn) {
    removeBtn.hidden = !hasAvatar;
  }
}

/**
 * Validates, reads, and persists a selected profile image file.
 *
 * @param {File} file Image file selected via input or drag-and-drop.
 * @param {function(): string} getCurrentEmail Callback returning active email.
 * @param {HTMLElement|null} errorEl Error display element.
 */
function processAvatarFile(file, getCurrentEmail, errorEl) {
  const fileError = validateAvatarFile(file);
  if (fileError) {
    if (errorEl) {
      errorEl.textContent = fileError;
    }
    return;
  }

  const reader = new FileReader();
  reader.addEventListener('load', () => {
    const dataUrl = typeof reader.result === 'string' ? reader.result : '';
    if (!dataUrl.startsWith('data:image/')) {
      if (errorEl) {
        errorEl.textContent = 'No se pudo procesar la imagen seleccionada.';
      }
      return;
    }

    const activeEmail = getCurrentEmail().toLowerCase();
    const users = getUsers();
    const userIndex = users.findIndex(
        (user) => user && typeof user.email === 'string'
          && user.email.toLowerCase() === activeEmail,
    );

    if (userIndex === -1) {
      if (errorEl) {
        errorEl.textContent = 'No se encontró la cuenta activa.';
      }
      return;
    }

    users[userIndex].avatar = dataUrl;
    try {
      saveUsers(users);
    } catch (storageError) {
      if (errorEl) {
        errorEl.textContent = 'No hay espacio suficiente en el navegador '
          + 'para guardar esta imagen.';
      }
      return;
    }

    if (errorEl) {
      errorEl.textContent = '';
    }
    renderAvatarPreview(dataUrl);
    window.JetlagAuth.updateNavbarAuthState();
  });

  reader.addEventListener('error', () => {
    if (errorEl) {
      errorEl.textContent = 'Ocurrió un error al leer el archivo.';
    }
  });

  reader.readAsDataURL(file);
}

/**
 * Initializes the profile photo upload, drag-and-drop, and removal controls.
 *
 * @param {function(): string} getCurrentEmail Callback returning active email.
 */
function initAvatarControls(getCurrentEmail) {
  const avatarPanel = document.getElementById('account-avatar-panel');
  const avatarInput = document.getElementById('avatar-input');
  const uploadBtn = document.getElementById('avatar-upload-btn');
  const removeBtn = document.getElementById('avatar-remove-btn');
  const errorEl = document.getElementById('avatar-error');

  if (!avatarInput || !uploadBtn) {
    return;
  }

  uploadBtn.addEventListener('click', () => {
    if (errorEl) {
      errorEl.textContent = '';
    }
    avatarInput.value = '';
    avatarInput.click();
  });

  avatarInput.addEventListener('change', () => {
    const file = avatarInput.files && avatarInput.files[0];
    if (!file) {
      return;
    }
    processAvatarFile(file, getCurrentEmail, errorEl);
    avatarInput.value = '';
  });

  if (avatarPanel) {
    ['dragenter', 'dragover'].forEach((eventName) => {
      avatarPanel.addEventListener(eventName, (event) => {
        event.preventDefault();
        event.stopPropagation();
        avatarPanel.classList.add('is-dragover');
      });
    });

    ['dragleave', 'drop'].forEach((eventName) => {
      avatarPanel.addEventListener(eventName, (event) => {
        event.preventDefault();
        event.stopPropagation();
        avatarPanel.classList.remove('is-dragover');
      });
    });

    avatarPanel.addEventListener('drop', (event) => {
      const files = event.dataTransfer && event.dataTransfer.files;
      const file = files && files[0];
      if (!file) {
        return;
      }
      processAvatarFile(file, getCurrentEmail, errorEl);
    });
  }

  if (removeBtn) {
    removeBtn.addEventListener('click', () => {
      const activeEmail = getCurrentEmail().toLowerCase();
      const users = getUsers();
      const userIndex = users.findIndex(
          (user) => user && typeof user.email === 'string'
            && user.email.toLowerCase() === activeEmail,
      );

      if (userIndex !== -1) {
        delete users[userIndex].avatar;
        saveUsers(users);
      }

      if (errorEl) {
        errorEl.textContent = '';
      }
      renderAvatarPreview('');
      window.JetlagAuth.updateNavbarAuthState();
    });
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const session = window.JetlagAuth
    ? window.JetlagAuth.getActiveSession()
    : null;

  if (!session) {
    window.location.href =
      `${ACCOUNT_LOGIN_URL}?redirect=${encodeURIComponent('account.html')}`;
    return;
  }

  let currentEmail = session.email.trim().toLowerCase();

  const form = document.getElementById('account-form');
  const nameInput = document.getElementById('account-name');
  const emailInput = document.getElementById('account-email');
  const birthDateInput = document.getElementById('account-birthdate');
  const phoneInput = document.getElementById('account-phone');
  const genderSelect = document.getElementById('account-gender');
  const feedbackEl = document.getElementById('account-feedback');

  if (!form || !nameInput || !emailInput || !birthDateInput
      || !phoneInput || !genderSelect) {
    return;
  }

  const users = getUsers();
  let userRecord = users.find(
      (user) => user && typeof user.email === 'string'
        && user.email.toLowerCase() === currentEmail,
  );

  if (!userRecord) {
    userRecord = {
      name: session.name || 'Huésped',
      email: currentEmail,
      password: '',
    };
    users.push(userRecord);
    saveUsers(users);
  }

  nameInput.value = userRecord.name || session.name || '';
  emailInput.value = userRecord.email || session.email || '';
  birthDateInput.value = userRecord.birthDate || '';
  phoneInput.value = userRecord.phone || '';
  genderSelect.value = userRecord.gender || '';
  renderAvatarPreview(userRecord.avatar || '');

  initAvatarControls(() => currentEmail);

  const watchedFields = [
    {input: nameInput, errorId: 'account-name-error'},
    {input: emailInput, errorId: 'account-email-error'},
    {input: birthDateInput, errorId: 'account-birthdate-error'},
    {input: phoneInput, errorId: 'account-phone-error'},
    {input: genderSelect, errorId: 'account-gender-error'},
  ];

  watchedFields.forEach(({input, errorId}) => {
    input.addEventListener('input', () => {
      setAccountFieldError(input, errorId, '');
      clearAccountFeedback(feedbackEl);
    });
  });

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearAccountFeedback(feedbackEl);

    const nameError = validateAccountName(nameInput.value);
    const emailError = validateAccountEmail(emailInput.value);
    const birthDateError = validateBirthDate(birthDateInput.value);
    const phoneError = validatePhone(phoneInput.value);

    setAccountFieldError(nameInput, 'account-name-error', nameError);
    setAccountFieldError(emailInput, 'account-email-error', emailError);
    setAccountFieldError(
        birthDateInput,
        'account-birthdate-error',
        birthDateError,
    );
    setAccountFieldError(phoneInput, 'account-phone-error', phoneError);

    if (nameError || emailError || birthDateError || phoneError) {
      showAccountFeedback(
          feedbackEl,
          'Revisa los campos marcados antes de guardar los cambios.',
          'error',
      );
      return;
    }

    const nextName = nameInput.value.trim();
    const nextEmail = emailInput.value.trim().toLowerCase();
    const latestUsers = getUsers();

    const duplicateUser = latestUsers.some(
        (user) => user && typeof user.email === 'string'
          && user.email.toLowerCase() === nextEmail
          && user.email.toLowerCase() !== currentEmail,
    );

    if (duplicateUser) {
      setAccountFieldError(
          emailInput,
          'account-email-error',
          'Este correo ya está registrado en otra cuenta.',
      );
      showAccountFeedback(
          feedbackEl,
          'El correo electrónico ingresado pertenece a otra cuenta.',
          'error',
      );
      return;
    }

    const targetIndex = latestUsers.findIndex(
        (user) => user && typeof user.email === 'string'
          && user.email.toLowerCase() === currentEmail,
    );

    if (targetIndex === -1) {
      showAccountFeedback(
          feedbackEl,
          'No se pudo localizar tu cuenta para actualizarla.',
          'error',
      );
      return;
    }

    latestUsers[targetIndex] = {
      ...latestUsers[targetIndex],
      name: nextName,
      email: nextEmail,
      birthDate: birthDateInput.value,
      phone: phoneInput.value.trim(),
      gender: genderSelect.value,
    };

    saveUsers(latestUsers);
    syncReservationsEmail(currentEmail, nextEmail);
    currentEmail = nextEmail;

    window.JetlagAuth.saveSession({
      name: nextName,
      email: nextEmail,
    });
    window.JetlagAuth.updateNavbarAuthState();

    showAccountFeedback(
        feedbackEl,
        'Tus datos se actualizaron correctamente.',
        'success',
    );
  });
});
