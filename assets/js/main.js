'use strict';

const BREAKPOINT_MD = 768;
const BREAKPOINT_LG = 1000;
const AUTOPLAY_INTERVAL_MS = 2500;
const SESSION_STORAGE_KEY = 'jetlag_session';
const SESSION_COOKIE_NAME = 'jetlag_session';
const SESSION_MAX_AGE_SECONDS = 604800;
const PROFILE_USERS_STORAGE_KEY = 'jetlag_users';

/**
 * Reads a cookie value by name from document.cookie.
 *
 * @param {string} name Cookie name.
 * @return {string|null} Decoded cookie value or null if not found.
 */
function getCookie(name) {
  const prefix = `${name}=`;
  const cookies = document.cookie.split(';');
  for (let i = 0; i < cookies.length; i += 1) {
    const cookie = cookies[i].trim();
    if (cookie.startsWith(prefix)) {
      return decodeURIComponent(cookie.slice(prefix.length));
    }
  }
  return null;
}

/**
 * Saves the active user session to both localStorage and a cookie.
 *
 * @param {{name: string, email: string}} user Authenticated user details.
 * @return {{name: string, email: string, loggedInAt: string}} Stored session.
 */
function saveSession(user) {
  const session = {
    name: user.name,
    email: user.email,
    loggedInAt: new Date().toISOString(),
  };
  const serialized = JSON.stringify(session);
  window.localStorage.setItem(SESSION_STORAGE_KEY, serialized);
  document.cookie = `${SESSION_COOKIE_NAME}=${encodeURIComponent(serialized)};`
    + ` path=/; max-age=${SESSION_MAX_AGE_SECONDS}; SameSite=Lax`;
  return session;
}

/**
 * Retrieves the current active session from localStorage or cookie.
 *
 * @return {{name: string, email: string, loggedInAt: string}|null} Active session.
 */
function getActiveSession() {
  const rawStorage = window.localStorage.getItem(SESSION_STORAGE_KEY);
  const rawCookie = getCookie(SESSION_COOKIE_NAME);
  const raw = rawStorage || rawCookie;

  if (!raw) {
    return null;
  }

  try {
    const parsed = JSON.parse(raw);
    if (!parsed || typeof parsed.email !== 'string' || !parsed.email) {
      return null;
    }
    if (!rawStorage) {
      window.localStorage.setItem(SESSION_STORAGE_KEY, raw);
    }
    if (!rawCookie) {
      document.cookie = `${SESSION_COOKIE_NAME}=${encodeURIComponent(raw)};`
        + ` path=/; max-age=${SESSION_MAX_AGE_SECONDS}; SameSite=Lax`;
    }
    return parsed;
  } catch (error) {
    clearSession();
    return null;
  }
}

/**
 * Clears the active user session from both localStorage and cookies.
 */
function clearSession() {
  window.localStorage.removeItem(SESSION_STORAGE_KEY);
  document.cookie = `${SESSION_COOKIE_NAME}=; path=/; max-age=0; SameSite=Lax`;
}

/**
 * Finds the stored user profile matching an email address.
 *
 * @param {string} email User email address.
 * @return {Object|null} Stored user profile or null if not found.
 */
function getStoredUserProfile(email) {
  const raw = window.localStorage.getItem(PROFILE_USERS_STORAGE_KEY);
  if (!raw || !email) {
    return null;
  }
  try {
    const users = JSON.parse(raw);
    if (!Array.isArray(users)) {
      return null;
    }
    const normalized = email.trim().toLowerCase();
    return users.find(
        (user) => user && typeof user.email === 'string'
          && user.email.toLowerCase() === normalized,
    ) || null;
  } catch (error) {
    return null;
  }
}

/**
 * Returns true when the current page renders authentication state from PHP.
 *
 * @return {boolean} Whether server-side PHP auth is active in the header.
 */
function isServerAuthMode() {
  return document.querySelector('header[data-auth-source="php"]') !== null;
}

/**
 * Updates the navigation bar elements according to the user's session state.
 */
function updateNavbarAuthState() {
  if (isServerAuthMode()) {
    return;
  }
  const reserveItem = document.getElementById('nav-reserve-item');
  const authItem = document.getElementById('nav-auth-item');
  const userItem = document.getElementById('nav-user-item');
  const dropdownName = document.getElementById('user-dropdown-name');
  const dropdownEmail = document.getElementById('user-dropdown-email');
  const userAvatar = document.getElementById('user-menu-avatar');
  const userIcon = document.getElementById('user-menu-icon');

  const session = getActiveSession();
  const isLoggedIn = session !== null;

  if (reserveItem) {
    reserveItem.hidden = !isLoggedIn;
  }
  if (authItem) {
    authItem.hidden = isLoggedIn;
  }
  if (userItem) {
    userItem.hidden = !isLoggedIn;
  }

  if (isLoggedIn) {
    if (dropdownName) {
      dropdownName.textContent = session.name || 'Huésped';
    }
    if (dropdownEmail) {
      dropdownEmail.textContent = session.email;
    }
    const profile = getStoredUserProfile(session.email);
    const hasAvatar = profile && typeof profile.avatar === 'string'
      && profile.avatar.startsWith('data:image/');
    if (userAvatar) {
      userAvatar.src = hasAvatar ? profile.avatar : '';
      userAvatar.hidden = !hasAvatar;
    }
    if (userIcon) {
      userIcon.hidden = hasAvatar;
    }
  } else {
    if (userAvatar) {
      userAvatar.src = '';
      userAvatar.hidden = true;
    }
    if (userIcon) {
      userIcon.hidden = false;
    }
  }
}

/**
 * Initializes the user profile dropdown menu and logout button.
 */
function initUserDropdown() {
  const userMenuBtn = document.getElementById('user-menu-btn');
  const userDropdown = document.getElementById('user-dropdown');
  const logoutBtn = document.getElementById('logout-btn');

  if (!userMenuBtn || !userDropdown) {
    return;
  }

  /**
   * Closes the user dropdown menu.
   */
  function closeDropdown() {
    userDropdown.hidden = true;
    userMenuBtn.setAttribute('aria-expanded', 'false');
  }

  userMenuBtn.addEventListener('click', (event) => {
    event.stopPropagation();
    const isHidden = userDropdown.hidden;
    userDropdown.hidden = !isHidden;
    userMenuBtn.setAttribute('aria-expanded', String(isHidden));
  });

  document.addEventListener('click', (event) => {
    if (!userDropdown.hidden && !userDropdown.contains(event.target)
        && event.target !== userMenuBtn) {
      closeDropdown();
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !userDropdown.hidden) {
      closeDropdown();
      userMenuBtn.focus();
    }
  });

  if (logoutBtn && !logoutBtn.form) {
    logoutBtn.addEventListener('click', () => {
      clearSession();
      closeDropdown();
      updateNavbarAuthState();
      if (window.location.pathname.endsWith('reservations.html')
          || window.location.pathname.endsWith('account.html')) {
        window.location.href = 'index.html';
      }
    });
  }
}

window.JetlagAuth = {
  clearSession,
  getActiveSession,
  saveSession,
  updateNavbarAuthState,
};

/**
 * Initializes the responsive mobile navigation menu toggle.
 */
function initMobileMenu() {
  const menuToggle = document.getElementById('menu-toggle');
  const menuList = document.getElementById('menulist');

  if (!menuToggle || !menuList) {
    return;
  }

  menuToggle.addEventListener('click', () => {
    const isOpen = menuList.classList.toggle('is-open');
    menuToggle.setAttribute('aria-expanded', String(isOpen));
  });

  const navLinks = menuList.querySelectorAll('a');
  navLinks.forEach((link) => {
    link.addEventListener('click', () => {
      if (menuList.classList.contains('is-open')) {
        menuList.classList.remove('is-open');
        menuToggle.setAttribute('aria-expanded', 'false');
      }
    });
  });
}

/**
 * Computes visible items and gap for a carousel based on viewport width.
 *
 * @param {HTMLElement} carouselEl Carousel root element.
 * @return {{items: number, gap: number}} Responsive layout configuration.
 */
function getCarouselLayout(carouselEl) {
  const width = window.innerWidth;
  const itemsSm = Number(carouselEl.dataset.itemsSm) || 1;
  const itemsMd = Number(carouselEl.dataset.itemsMd) || itemsSm;
  const itemsLg = Number(carouselEl.dataset.itemsLg) || itemsMd;
  const gapMd = Number(carouselEl.dataset.gapMd) || 0;
  const gapLg = Number(carouselEl.dataset.gapLg) || gapMd;

  if (width >= BREAKPOINT_LG) {
    return {items: itemsLg, gap: gapLg};
  }
  if (width >= BREAKPOINT_MD) {
    return {items: itemsMd, gap: gapMd};
  }
  return {items: itemsSm, gap: 0};
}

/**
 * Initializes a single Vanilla JS carousel instance.
 *
 * @param {HTMLElement} carouselEl Carousel root element.
 */
function initCarousel(carouselEl) {
  const track = carouselEl.querySelector('.carousel-track');
  if (!track) {
    return;
  }

  const slides = Array.from(track.children);
  if (slides.length === 0) {
    return;
  }

  const prevBtn = carouselEl.querySelector('.carousel-prev');
  const nextBtn = carouselEl.querySelector('.carousel-next');
  const dotsContainer = carouselEl.querySelector('.carousel-dots');
  const hasDots = carouselEl.dataset.dots === 'true' && dotsContainer !== null;
  const hasAutoplay = carouselEl.dataset.autoplay === 'true';
  const prefersReducedMotion = window.matchMedia(
      '(prefers-reduced-motion: reduce)',
  ).matches;

  let currentIndex = 0;
  let itemsPerView = 1;
  let gapPx = 0;
  let autoplayTimer = null;

  /**
   * Renders pagination dot buttons when dots are enabled.
   *
   * @param {number} totalPositions Number of valid slide positions.
   */
  function renderDots(totalPositions) {
    if (!hasDots) {
      return;
    }

    dotsContainer.innerHTML = '';
    for (let i = 0; i < totalPositions; i += 1) {
      const dot = document.createElement('button');
      dot.type = 'button';
      dot.className = 'carousel-dot';
      dot.setAttribute('aria-label', `Ir a la diapositiva ${i + 1}`);
      if (i === currentIndex) {
        dot.classList.add('active');
      }
      dot.addEventListener('click', () => {
        goToSlide(i);
      });
      dotsContainer.appendChild(dot);
    }
  }

  /**
   * Updates active state on pagination dots.
   */
  function updateDots() {
    if (!hasDots) {
      return;
    }
    const dots = dotsContainer.querySelectorAll('.carousel-dot');
    dots.forEach((dot, idx) => {
      dot.classList.toggle('active', idx === currentIndex);
    });
  }

  /**
   * Applies layout CSS custom properties and translates the track.
   */
  function updateCarousel() {
    const layout = getCarouselLayout(carouselEl);
    itemsPerView = layout.items;
    gapPx = layout.gap;

    carouselEl.style.setProperty('--carousel-items', String(itemsPerView));
    carouselEl.style.setProperty('--carousel-gap', `${gapPx}px`);

    const maxIndex = Math.max(0, slides.length - itemsPerView);
    if (currentIndex > maxIndex) {
      currentIndex = maxIndex;
    }

    const slideWidth = slides[0].getBoundingClientRect().width;
    const offset = currentIndex * (slideWidth + gapPx);
    track.style.transform = `translateX(-${offset}px)`;

    renderDots(maxIndex + 1);
    updateDots();
  }

  /**
   * Moves the carousel to a target index with loop wrapping.
   *
   * @param {number} targetIndex Desired slide index.
   */
  function goToSlide(targetIndex) {
    const maxIndex = Math.max(0, slides.length - itemsPerView);
    if (targetIndex > maxIndex) {
      currentIndex = 0;
    } else if (targetIndex < 0) {
      currentIndex = maxIndex;
    } else {
      currentIndex = targetIndex;
    }

    const slideWidth = slides[0].getBoundingClientRect().width;
    const offset = currentIndex * (slideWidth + gapPx);
    track.style.transform = `translateX(-${offset}px)`;
    updateDots();
  }

  /**
   * Starts automatic slide advancement when enabled.
   */
  function startAutoplay() {
    if (!hasAutoplay || prefersReducedMotion || autoplayTimer !== null) {
      return;
    }
    autoplayTimer = window.setInterval(() => {
      goToSlide(currentIndex + 1);
    }, AUTOPLAY_INTERVAL_MS);
  }

  /**
   * Stops automatic slide advancement.
   */
  function stopAutoplay() {
    if (autoplayTimer !== null) {
      window.clearInterval(autoplayTimer);
      autoplayTimer = null;
    }
  }

  if (prevBtn) {
    prevBtn.addEventListener('click', () => {
      goToSlide(currentIndex - 1);
    });
  }

  if (nextBtn) {
    nextBtn.addEventListener('click', () => {
      goToSlide(currentIndex + 1);
    });
  }

  if (hasAutoplay) {
    carouselEl.addEventListener('mouseenter', stopAutoplay);
    carouselEl.addEventListener('mouseleave', startAutoplay);
    startAutoplay();
  }

  window.addEventListener('resize', updateCarousel);
  updateCarousel();
}

/**
 * Initializes all carousels present on the page.
 */
function initAllCarousels() {
  const carousels = document.querySelectorAll('[data-carousel]');
  carousels.forEach((carouselEl) => {
    initCarousel(carouselEl);
  });
}

document.addEventListener('DOMContentLoaded', () => {
  initMobileMenu();
  updateNavbarAuthState();
  initUserDropdown();
  initAllCarousels();
});
