'use strict';

const ACCOUNT_MIN_NAME_LENGTH = 2;
const ACCOUNT_EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const ACCOUNT_PHONE_PATTERN = /^[+\d\s()-]{7,20}$/;
const ALLOWED_IMAGE_MIME_TYPES = ['image/png', 'image/jpeg', 'image/webp'];
const ALLOWED_IMAGE_EXTENSIONS = ['.png', '.jpg', '.jpeg', '.webp'];
const MAX_AVATAR_BYTES = 2 * 1024 * 1024;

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
  if (value < '1900-01-01') {
    return 'La fecha de nacimiento no puede ser anterior a 1900.';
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
 * Validates that a selected file is a JPG, PNG, or WebP image within 2 MB.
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
    return 'Formato no permitido. Selecciona una imagen JPG, PNG o WebP.';
  }
  if (file.size <= 0 || file.size > MAX_AVATAR_BYTES) {
    return 'La imagen supera el límite de 2 MB. Elige un archivo más ligero.';
  }
  return '';
}

/**
 * Updates the avatar preview UI in the account page and navbar.
 *
 * @param {string} avatarUrl URL of the profile picture or empty string.
 * @param {boolean=} updateNavbar Whether to also update the navbar avatar.
 */
function renderAvatarPreview(avatarUrl, updateNavbar = true) {
  const previewImg = document.getElementById('account-avatar-img');
  const placeholder = document.getElementById('account-avatar-placeholder');
  const uploadBtn = document.getElementById('avatar-upload-btn');
  const removeBtn = document.getElementById('avatar-remove-btn');

  const hasAvatar = typeof avatarUrl === 'string' && avatarUrl.length > 0;

  if (previewImg) {
    previewImg.src = hasAvatar ? avatarUrl : '';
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

  if (updateNavbar) {
    const navAvatar = document.getElementById('user-menu-avatar');
    const navIcon = document.getElementById('user-menu-icon');
    if (navAvatar) {
      navAvatar.src = hasAvatar ? avatarUrl : '';
      navAvatar.hidden = !hasAvatar;
    }
    if (navIcon) {
      navIcon.hidden = hasAvatar;
    }
  }
}

/**
 * Synchronizes the user's name and email in the navbar dropdown.
 *
 * @param {string} name Updated user name.
 * @param {string} email Updated user email.
 */
function syncNavbarProfile(name, email) {
  const dropdownName = document.getElementById('user-dropdown-name');
  const dropdownEmail = document.getElementById('user-dropdown-email');
  if (dropdownName) {
    dropdownName.textContent = name || 'Huésped';
  }
  if (dropdownEmail) {
    dropdownEmail.textContent = email || '';
  }
}

/**
 * Reads the CSRF token from the account form.
 *
 * @param {HTMLFormElement} form Account form element.
 * @return {string} CSRF token value.
 */
function getCsrfToken(form) {
  const tokenInput = form.querySelector('input[name="csrf_token"]');
  return tokenInput ? tokenInput.value : '';
}

/**
 * Parses a JSON response safely.
 *
 * @param {Response} response Fetch response.
 * @return {Promise<Object|null>} Parsed payload or null.
 */
async function parseJsonSafe(response) {
  try {
    return await response.json();
  } catch (error) {
    return null;
  }
}

/**
 * Initializes the profile photo upload, drag-and-drop, and removal controls.
 *
 * @param {Object} config Endpoint URLs and state callbacks.
 */
function initAvatarControls(config) {
  const avatarPanel = document.getElementById('account-avatar-panel');
  const avatarInput = document.getElementById('avatar-input');
  const uploadBtn = document.getElementById('avatar-upload-btn');
  const removeBtn = document.getElementById('avatar-remove-btn');
  const errorEl = document.getElementById('avatar-error');

  if (!avatarInput || !uploadBtn) {
    return;
  }

  let isBusy = false;

  const setBusy = (busy) => {
    isBusy = busy;
    uploadBtn.disabled = busy;
    if (removeBtn) {
      removeBtn.disabled = busy;
    }
  };

  const handleUpload = async (file) => {
    if (isBusy) {
      return;
    }
    const fileError = validateAvatarFile(file);
    if (fileError) {
      if (errorEl) {
        errorEl.textContent = fileError;
      }
      return;
    }

    if (errorEl) {
      errorEl.textContent = '';
    }
    clearAccountFeedback(config.feedbackEl);

    const previousUrl = config.getCurrentAvatarUrl();
    const tempPreviewUrl = URL.createObjectURL(file);
    renderAvatarPreview(tempPreviewUrl, false);
    setBusy(true);

    const body = new FormData();
    body.append('csrf_token', config.getCsrfToken());
    body.append('avatar', file);

    try {
      const response = await fetch(config.uploadUrl, {
        method: 'POST',
        body,
        credentials: 'same-origin',
      });
      const payload = await parseJsonSafe(response);

      if (response.status === 401) {
        window.location.href = 'login.php?redirect=account.php';
        return;
      }

      if (!response.ok || !payload || !payload.ok || !payload.avatar_url) {
        renderAvatarPreview(previousUrl, true);
        if (errorEl) {
          errorEl.textContent = (payload && payload.error)
            || 'No se pudo subir la fotografía de perfil.';
        }
        return;
      }

      config.setCurrentAvatarUrl(payload.avatar_url);
      renderAvatarPreview(payload.avatar_url, true);
      showAccountFeedback(
          config.feedbackEl,
          payload.message || 'Foto de perfil actualizada correctamente.',
          'success',
      );
    } catch (error) {
      renderAvatarPreview(previousUrl, true);
      if (errorEl) {
        errorEl.textContent =
          'Error de conexión al subir la fotografía. Inténtalo de nuevo.';
      }
    } finally {
      URL.revokeObjectURL(tempPreviewUrl);
      setBusy(false);
    }
  };

  uploadBtn.addEventListener('click', () => {
    if (isBusy) {
      return;
    }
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
    handleUpload(file);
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
      handleUpload(file);
    });
  }

  if (removeBtn) {
    removeBtn.addEventListener('click', async () => {
      if (isBusy) {
        return;
      }
      if (errorEl) {
        errorEl.textContent = '';
      }
      clearAccountFeedback(config.feedbackEl);
      setBusy(true);

      const body = new FormData();
      body.append('csrf_token', config.getCsrfToken());

      try {
        const response = await fetch(config.deleteUrl, {
          method: 'POST',
          body,
          credentials: 'same-origin',
        });
        const payload = await parseJsonSafe(response);

        if (response.status === 401) {
          window.location.href = 'login.php?redirect=account.php';
          return;
        }

        if (!response.ok || !payload || !payload.ok) {
          if (errorEl) {
            errorEl.textContent = (payload && payload.error)
              || 'No se pudo eliminar la fotografía de perfil.';
          }
          return;
        }

        config.setCurrentAvatarUrl('');
        renderAvatarPreview('', true);
        showAccountFeedback(
            config.feedbackEl,
            payload.message || 'Foto de perfil eliminada correctamente.',
            'success',
        );
      } catch (error) {
        if (errorEl) {
          errorEl.textContent =
            'Error de conexión al eliminar la fotografía. Inténtalo de nuevo.';
        }
      } finally {
        setBusy(false);
      }
    });
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const section = document.querySelector('.account-section');
  const form = document.getElementById('account-form');
  const nameInput = document.getElementById('account-name');
  const emailInput = document.getElementById('account-email');
  const birthDateInput = document.getElementById('account-birthdate');
  const phoneInput = document.getElementById('account-phone');
  const genderSelect = document.getElementById('account-gender');
  const feedbackEl = document.getElementById('account-feedback');

  if (!section || !form || !nameInput || !emailInput || !birthDateInput
      || !phoneInput || !genderSelect) {
    return;
  }

  const profileUrl = section.dataset.profileUrl
    || 'actions/account-profile-update.php';
  const uploadUrl = section.dataset.avatarUploadUrl
    || 'actions/account-avatar-upload.php';
  const deleteUrl = section.dataset.avatarDeleteUrl
    || 'actions/account-avatar-delete.php';
  let currentAvatarUrl = section.dataset.avatarUrl || '';

  initAvatarControls({
    uploadUrl,
    deleteUrl,
    feedbackEl,
    getCsrfToken: () => getCsrfToken(form),
    getCurrentAvatarUrl: () => currentAvatarUrl,
    setCurrentAvatarUrl: (nextUrl) => {
      currentAvatarUrl = nextUrl;
    },
  });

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

  const submitBtn = form.querySelector('button[type="submit"]');

  form.addEventListener('submit', async (event) => {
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
    setAccountFieldError(genderSelect, 'account-gender-error', '');

    if (nameError || emailError || birthDateError || phoneError) {
      showAccountFeedback(
          feedbackEl,
          'Revisa los campos marcados antes de guardar los cambios.',
          'error',
      );
      return;
    }

    if (submitBtn) {
      submitBtn.disabled = true;
    }

    const body = new FormData(form);

    try {
      const response = await fetch(profileUrl, {
        method: 'POST',
        body,
        credentials: 'same-origin',
      });
      const payload = await parseJsonSafe(response);

      if (response.status === 401) {
        window.location.href = 'login.php?redirect=account.php';
        return;
      }

      if (!response.ok || !payload || !payload.ok) {
        const errors = (payload && payload.errors) || {};
        setAccountFieldError(
            nameInput,
            'account-name-error',
            errors.name || '',
        );
        setAccountFieldError(
            emailInput,
            'account-email-error',
            errors.email || '',
        );
        setAccountFieldError(
            birthDateInput,
            'account-birthdate-error',
            errors.birth_date || '',
        );
        setAccountFieldError(
            phoneInput,
            'account-phone-error',
            errors.phone || '',
        );
        setAccountFieldError(
            genderSelect,
            'account-gender-error',
            errors.gender || '',
        );

        showAccountFeedback(
            feedbackEl,
            (payload && payload.error)
              || 'No fue posible guardar los cambios.',
            'error',
        );
        return;
      }

      const updatedUser = payload.user || {};
      nameInput.value = updatedUser.name || nameInput.value.trim();
      emailInput.value = updatedUser.email || emailInput.value.trim();
      birthDateInput.value = updatedUser.birth_date || '';
      phoneInput.value = updatedUser.phone || '';
      genderSelect.value = updatedUser.gender || '';

      syncNavbarProfile(nameInput.value, emailInput.value);

      showAccountFeedback(
          feedbackEl,
          payload.message || 'Tus datos se actualizaron correctamente.',
          'success',
      );
    } catch (error) {
      showAccountFeedback(
          feedbackEl,
          'Error de conexión al guardar los cambios. Inténtalo de nuevo.',
          'error',
      );
    } finally {
      if (submitBtn) {
        submitBtn.disabled = false;
      }
    }
  });
});
