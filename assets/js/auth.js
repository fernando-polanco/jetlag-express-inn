'use strict';

const MIN_PASSWORD_LENGTH = 8;
const MAX_PASSWORD_LENGTH = 72;
const MIN_NAME_LENGTH = 2;
const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const LETTER_PATTERN = /[A-Za-z]/;
const DIGIT_PATTERN = /\d/;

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
  feedbackEl.setAttribute('role', type === 'success' ? 'status' : 'alert');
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
  if (trimmed.length > 190 || !EMAIL_PATTERN.test(trimmed)) {
    return 'Ingresa un correo electrónico válido (ej. usuario@dominio.com).';
  }
  return '';
}

/**
 * Validates a password string.
 *
 * @param {string} password Raw password input.
 * @param {boolean} enforceComplexity Whether to enforce registration rules.
 * @return {string} Error message or empty string if valid.
 */
function validatePassword(password, enforceComplexity = false) {
  if (!password) {
    return 'La contraseña es obligatoria.';
  }
  if (password.length > MAX_PASSWORD_LENGTH) {
    return `La contraseña no puede superar ${MAX_PASSWORD_LENGTH} caracteres.`;
  }
  if (!enforceComplexity) {
    return '';
  }
  if (password.length < MIN_PASSWORD_LENGTH) {
    return `La contraseña debe tener al menos ${MIN_PASSWORD_LENGTH} caracteres.`;
  }
  if (!LETTER_PATTERN.test(password) || !DIGIT_PATTERN.test(password)) {
    return 'La contraseña debe incluir al menos una letra y un número.';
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
  if (trimmed.length < MIN_NAME_LENGTH || trimmed.length > 100) {
    return `El nombre debe tener entre ${MIN_NAME_LENGTH} y 100 caracteres.`;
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
 * Submits an authentication form to a PHP endpoint using fetch and JSON.
 *
 * @param {HTMLFormElement} form Submitted form element.
 * @param {HTMLElement} feedbackEl Form feedback banner element.
 * @param {Object<string, {input: HTMLInputElement, errorId: string}>} fieldMap
 *     Map of server field error keys to DOM elements.
 */
async function submitAuthForm(form, feedbackEl, fieldMap) {
  const submitBtn = form.querySelector('button[type="submit"]');
  if (submitBtn) {
    submitBtn.disabled = true;
  }

  try {
    const response = await window.fetch(form.action, {
      method: 'POST',
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: new FormData(form),
      credentials: 'same-origin',
    });

    const data = await response.json();

    if (!response.ok || !data.ok) {
      if (data.errors && typeof data.errors === 'object') {
        Object.entries(data.errors).forEach(([key, msg]) => {
          const target = fieldMap[key];
          if (target && typeof msg === 'string') {
            setFieldError(target.input, target.errorId, msg);
          }
        });
      }
      showFormFeedback(
          feedbackEl,
          data.error || 'No fue posible procesar la solicitud.',
          'error',
      );
      if (submitBtn) {
        submitBtn.disabled = false;
      }
      return;
    }

    if (window.JetlagSession && data.user) {
      window.JetlagSession.save(data.user, data.remember !== false);
    }

    showFormFeedback(
        feedbackEl,
        data.message || 'Operación exitosa. Redirigiendo...',
        'success',
    );
    window.location.href = data.redirect || 'index.php';
  } catch (error) {
    showFormFeedback(
        feedbackEl,
        'No se pudo conectar con el servidor. Inténtalo de nuevo.',
        'error',
    );
    if (submitBtn) {
      submitBtn.disabled = false;
    }
  }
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

  const fieldMap = {
    email: {input: emailInput, errorId: 'login-email-error'},
    password: {input: passwordInput, errorId: 'login-password-error'},
  };

  bindClearOnInput(Object.values(fieldMap), feedbackEl);

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearFormFeedback(feedbackEl);

    const emailError = validateEmail(emailInput.value);
    const passwordError = validatePassword(passwordInput.value, false);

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

    submitAuthForm(form, feedbackEl, fieldMap);
  });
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

  const fieldMap = {
    name: {input: nameInput, errorId: 'register-name-error'},
    email: {input: emailInput, errorId: 'register-email-error'},
    password: {input: passwordInput, errorId: 'register-password-error'},
    confirm_password: {
      input: confirmInput,
      errorId: 'register-confirm-password-error',
    },
  };

  bindClearOnInput(Object.values(fieldMap), feedbackEl);

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearFormFeedback(feedbackEl);

    const nameError = validateName(nameInput.value);
    const emailError = validateEmail(emailInput.value);
    const passwordError = validatePassword(passwordInput.value, true);
    const confirmError = validateConfirmPassword(
        passwordInput.value,
        confirmInput.value,
    );

    setFieldError(nameInput, 'register-name-error', nameError);
    setFieldError(emailInput, 'register-email-error', emailError);
    setFieldError(passwordInput, 'register-password-error', passwordError);
    setFieldError(
        confirmInput,
        'register-confirm-password-error',
        confirmError,
    );

    if (nameError || emailError || passwordError || confirmError) {
      showFormFeedback(
          feedbackEl,
          'Corrige los errores del formulario para completar tu registro.',
          'error',
      );
      return;
    }

    submitAuthForm(form, feedbackEl, fieldMap);
  });
}

document.addEventListener('DOMContentLoaded', () => {
  initAuthTabs();
  initLoginForm();
  initRegisterForm();
});
