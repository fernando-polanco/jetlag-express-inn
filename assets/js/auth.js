'use strict';

const USERS_STORAGE_KEY = 'jetlag_users';
const MIN_PASSWORD_LENGTH = 6;
const MIN_NAME_LENGTH = 2;
const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/**
 * Reads the simulated list of registered users from localStorage.
 *
 * @return {Array<{name: string, email: string, password: string}>} Registered users.
 */
function getRegisteredUsers() {
  const raw = window.localStorage.getItem(USERS_STORAGE_KEY);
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
 * Persists the simulated list of registered users in localStorage.
 *
 * @param {Array<{name: string, email: string, password: string}>} users User list.
 */
function saveRegisteredUsers(users) {
  window.localStorage.setItem(USERS_STORAGE_KEY, JSON.stringify(users));
}

/**
 * Displays or clears a validation error message for a specific input field.
 *
 * @param {HTMLInputElement} inputEl Target form input element.
 * @param {string} errorId ID of the associated error span element.
 * @param {string} message Error message to display, or empty string to clear.
 */
function setFieldError(inputEl, errorId, message) {
  const errorEl = document.getElementById(errorId);
  if (message) {
    inputEl.classList.add('is-invalid');
    inputEl.setAttribute('aria-invalid', 'true');
  } else {
    inputEl.classList.remove('is-invalid');
    inputEl.removeAttribute('aria-invalid');
  }
  if (errorEl) {
    errorEl.textContent = message;
  }
}

/**
 * Displays a global feedback banner inside a form.
 *
 * @param {HTMLElement} feedbackEl Feedback container element.
 * @param {string} message Message text.
 * @param {'error'|'success'} type Visual status type.
 */
function showFormFeedback(feedbackEl, message, type) {
  if (!feedbackEl) {
    return;
  }
  feedbackEl.textContent = message;
  feedbackEl.classList.remove('is-error', 'is-success');
  feedbackEl.classList.add(type === 'success' ? 'is-success' : 'is-error');
  feedbackEl.hidden = false;
}

/**
 * Hides a form's global feedback banner.
 *
 * @param {HTMLElement} feedbackEl Feedback container element.
 */
function clearFormFeedback(feedbackEl) {
  if (!feedbackEl) {
    return;
  }
  feedbackEl.hidden = true;
  feedbackEl.textContent = '';
  feedbackEl.classList.remove('is-error', 'is-success');
}

/**
 * Validates an email address string.
 *
 * @param {string} email Raw email input.
 * @return {string} Error message or empty string if valid.
 */
function validateEmail(email) {
  const trimmed = email.trim();
  if (!trimmed) {
    return 'El correo electrónico es obligatorio.';
  }
  if (!EMAIL_PATTERN.test(trimmed)) {
    return 'Ingresa un correo electrónico válido (ej. usuario@dominio.com).';
  }
  return '';
}

/**
 * Validates a password string.
 *
 * @param {string} password Raw password input.
 * @return {string} Error message or empty string if valid.
 */
function validatePassword(password) {
  if (!password) {
    return 'La contraseña es obligatoria.';
  }
  if (password.length < MIN_PASSWORD_LENGTH) {
    return `La contraseña debe tener al menos ${MIN_PASSWORD_LENGTH} caracteres.`;
  }
  return '';
}

/**
 * Validates a user's full name.
 *
 * @param {string} name Raw name input.
 * @return {string} Error message or empty string if valid.
 */
function validateName(name) {
  const trimmed = name.trim();
  if (!trimmed) {
    return 'El nombre completo es obligatorio.';
  }
  if (trimmed.length < MIN_NAME_LENGTH) {
    return `El nombre debe tener al menos ${MIN_NAME_LENGTH} caracteres.`;
  }
  return '';
}

/**
 * Validates password confirmation matches the original password.
 *
 * @param {string} password Original password.
 * @param {string} confirmPassword Confirmation password.
 * @return {string} Error message or empty string if valid.
 */
function validateConfirmPassword(password, confirmPassword) {
  if (!confirmPassword) {
    return 'Confirma tu contraseña para continuar.';
  }
  if (password !== confirmPassword) {
    return 'Las contraseñas no coinciden.';
  }
  return '';
}

/**
 * Initializes the login/register tab switcher.
 */
function initAuthTabs() {
  const loginTab = document.getElementById('tab-login');
  const registerTab = document.getElementById('tab-register');
  const loginForm = document.getElementById('login-form');
  const registerForm = document.getElementById('register-form');

  if (!loginTab || !registerTab || !loginForm || !registerForm) {
    return;
  }

  /**
   * Activates the selected authentication tab and shows its form.
   *
   * @param {'login'|'register'} mode Target mode.
   */
  function switchTab(mode) {
    const isLogin = mode === 'login';
    loginTab.classList.toggle('is-active', isLogin);
    registerTab.classList.toggle('is-active', !isLogin);
    loginTab.setAttribute('aria-selected', String(isLogin));
    registerTab.setAttribute('aria-selected', String(!isLogin));
    loginForm.hidden = !isLogin;
    registerForm.hidden = isLogin;
  }

  loginTab.addEventListener('click', () => {
    switchTab('login');
  });

  registerTab.addEventListener('click', () => {
    switchTab('register');
  });
}

/**
 * Attaches input listeners to clear field errors as the user types.
 *
 * @param {Array<{input: HTMLInputElement, errorId: string}>} fields Field pairs.
 * @param {HTMLElement} feedbackEl Form feedback banner element.
 */
function bindClearOnInput(fields, feedbackEl) {
  fields.forEach(({input, errorId}) => {
    if (!input) {
      return;
    }
    input.addEventListener('input', () => {
      setFieldError(input, errorId, '');
      clearFormFeedback(feedbackEl);
    });
  });
}

/**
 * Initializes validation and submission handling for the login form.
 */
function initLoginForm() {
  const form = document.getElementById('login-form');
  const emailInput = document.getElementById('login-email');
  const passwordInput = document.getElementById('login-password');
  const feedbackEl = document.getElementById('login-feedback');

  if (!form || !emailInput || !passwordInput) {
    return;
  }

  bindClearOnInput(
      [
        {input: emailInput, errorId: 'login-email-error'},
        {input: passwordInput, errorId: 'login-password-error'},
      ],
      feedbackEl,
  );

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearFormFeedback(feedbackEl);

    const emailError = validateEmail(emailInput.value);
    const passwordError = validatePassword(passwordInput.value);

    setFieldError(emailInput, 'login-email-error', emailError);
    setFieldError(passwordInput, 'login-password-error', passwordError);

    if (emailError || passwordError) {
      showFormFeedback(
          feedbackEl,
          'Revisa los campos marcados antes de iniciar sesión.',
          'error',
      );
      return;
    }

    const normalizedEmail = emailInput.value.trim().toLowerCase();
    const users = getRegisteredUsers();
    const matchedUser = users.find(
        (user) => user.email.toLowerCase() === normalizedEmail
          && user.password === passwordInput.value,
    );

    if (!matchedUser) {
      showFormFeedback(
          feedbackEl,
          'Correo o contraseña incorrectos. Si aún no tienes cuenta, regístrate.',
          'error',
      );
      return;
    }

    window.JetlagAuth.saveSession({
      name: matchedUser.name,
      email: matchedUser.email,
    });
    window.JetlagAuth.updateNavbarAuthState();
    showFormFeedback(
        feedbackEl,
        `¡Bienvenido de nuevo, ${matchedUser.name}! Redirigiendo...`,
        'success',
    );
    window.setTimeout(() => {
      window.location.href = getPostLoginRedirectUrl();
    }, 600);
  });
}

/**
 * Returns a safe post-login redirect URL from the query string, or index.html.
 *
 * @return {string} Relative target URL after authentication.
 */
function getPostLoginRedirectUrl() {
  const params = new URLSearchParams(window.location.search);
  const redirect = (params.get('redirect') || '').trim();
  if (/^(reservations|account)\.html([?#][^\r\n]*)?$/.test(redirect)) {
    return redirect;
  }
  return 'index.html';
}

/**
 * Initializes validation and submission handling for the registration form.
 */
function initRegisterForm() {
  const form = document.getElementById('register-form');
  const nameInput = document.getElementById('register-name');
  const emailInput = document.getElementById('register-email');
  const passwordInput = document.getElementById('register-password');
  const confirmInput = document.getElementById('register-confirm-password');
  const feedbackEl = document.getElementById('register-feedback');

  if (!form || !nameInput || !emailInput || !passwordInput || !confirmInput) {
    return;
  }

  bindClearOnInput(
      [
        {input: nameInput, errorId: 'register-name-error'},
        {input: emailInput, errorId: 'register-email-error'},
        {input: passwordInput, errorId: 'register-password-error'},
        {input: confirmInput, errorId: 'register-confirm-password-error'},
      ],
      feedbackEl,
  );

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearFormFeedback(feedbackEl);

    const nameError = validateName(nameInput.value);
    const emailError = validateEmail(emailInput.value);
    const passwordError = validatePassword(passwordInput.value);
    const confirmError = validateConfirmPassword(
        passwordInput.value,
        confirmInput.value,
    );

    setFieldError(nameInput, 'register-name-error', nameError);
    setFieldError(emailInput, 'register-email-error', emailError);
    setFieldError(passwordInput, 'register-password-error', passwordError);
    setFieldError(confirmInput, 'register-confirm-password-error', confirmError);

    if (nameError || emailError || passwordError || confirmError) {
      showFormFeedback(
          feedbackEl,
          'Corrige los errores del formulario para completar tu registro.',
          'error',
      );
      return;
    }

    const normalizedEmail = emailInput.value.trim().toLowerCase();
    const users = getRegisteredUsers();
    const emailExists = users.some(
        (user) => user.email.toLowerCase() === normalizedEmail,
    );

    if (emailExists) {
      setFieldError(
          emailInput,
          'register-email-error',
          'Este correo electrónico ya está registrado.',
      );
      showFormFeedback(
          feedbackEl,
          'Ya existe una cuenta con ese correo. Intenta iniciar sesión.',
          'error',
      );
      return;
    }

    const newUser = {
      name: nameInput.value.trim(),
      email: normalizedEmail,
      password: passwordInput.value,
    };

    users.push(newUser);
    saveRegisteredUsers(users);
    window.JetlagAuth.saveSession({
      name: newUser.name,
      email: newUser.email,
    });
    window.JetlagAuth.updateNavbarAuthState();

    showFormFeedback(
        feedbackEl,
        '¡Cuenta creada con éxito! Redirigiendo...',
        'success',
    );
    window.setTimeout(() => {
      window.location.href = getPostLoginRedirectUrl();
    }, 600);
  });
}

document.addEventListener('DOMContentLoaded', () => {
  if (window.JetlagAuth && window.JetlagAuth.getActiveSession()) {
    window.location.href = getPostLoginRedirectUrl();
    return;
  }
  initAuthTabs();
  initLoginForm();
  initRegisterForm();
});
