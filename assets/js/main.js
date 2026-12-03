'use strict';

const BREAKPOINT_MD = 768;
const BREAKPOINT_LG = 1000;
const AUTOPLAY_INTERVAL_MS = 2500;
const SESSION_STORAGE_KEY = 'jetlag_session';
const SESSION_REMEMBER_MS = 30 * 24 * 60 * 60 * 1000;

/**
 * Client-side session mirror in localStorage synchronized with PHP cookies.
 */
const JetlagSession = {
  /**
   * Saves non-sensitive guest session metadata into localStorage.
   *
   * @param {{name: string, email: string, role: string, avatar_path?: ?string}} user
   * @param {boolean} persistent Whether persistence is enabled.
   */
  save(user, persistent = true) {
    if (!persistent || !user || user.role !== 'guest') {
      this.clear();
      return;
    }
    const now = Date.now();
    const payload = {
      authenticated: true,
      user: {
        name: String(user.name || ''),
        email: String(user.email || ''),
        role: String(user.role || 'guest'),
        avatar_path: user.avatar_path || null,
      },
      savedAt: now,
      expiresAt: now + SESSION_REMEMBER_MS,
    };
    try {
      window.localStorage.setItem(SESSION_STORAGE_KEY, JSON.stringify(payload));
    } catch (error) {
      // Ignore storage quota or private mode restrictions.
    }
  },

  /**
   * Reads the stored session snapshot if present and not expired.
   *
   * @return {?Object} Parsed session object or null.
   */
  load() {
    try {
      const raw = window.localStorage.getItem(SESSION_STORAGE_KEY);
      if (!raw) {
        return null;
      }
      const parsed = JSON.parse(raw);
      if (!parsed || parsed.authenticated !== true || !parsed.user) {
        this.clear();
        return null;
      }
      if (typeof parsed.expiresAt !== 'number' || parsed.expiresAt <= Date.now()) {
        this.clear();
        return null;
      }
      return parsed;
    } catch (error) {
      this.clear();
      return null;
    }
  },

  /**
   * Removes the stored session snapshot from localStorage.
   */
  clear() {
    try {
      window.localStorage.removeItem(SESSION_STORAGE_KEY);
    } catch (error) {
      // Ignore storage restrictions.
    }
  },
};

window.JetlagSession = JetlagSession;

/**
 * Reconciles localStorage session state with the PHP-rendered header and backend.
 */
async function syncSessionState() {
  const headerEl = document.querySelector('header[data-auth-source="php"]');
  if (!headerEl) {
    return;
  }

  const isAuthenticated = headerEl.dataset.authenticated === '1';
  const hasRemember = headerEl.dataset.remember === '1';
  const sessionUrl = headerEl.dataset.sessionUrl || '';
  const rawUser = headerEl.dataset.authUser || '';
  const stored = JetlagSession.load();

  if (isAuthenticated) {
    if (!hasRemember) {
      JetlagSession.clear();
      return;
    }
    if (rawUser) {
      try {
        JetlagSession.save(JSON.parse(rawUser), true);
      } catch (error) {
        // Ignore malformed attribute JSON.
      }
    }
    return;
  }

  if (!stored || !sessionUrl) {
    return;
  }

  try {
    const response = await window.fetch(sessionUrl, {
      method: 'GET',
      headers: {'Accept': 'application/json'},
      credentials: 'same-origin',
    });
    if (!response.ok) {
      return;
    }
    const data = await response.json();
    if (data && data.authenticated && data.user) {
      JetlagSession.save(data.user, true);
      window.location.reload();
      return;
    }
    JetlagSession.clear();
  } catch (error) {
    // Keep existing UI if offline or request fails.
  }
}

/**
 * Clears localStorage when the user submits the logout form and syncs tabs.
 */
function initSessionSync() {
  const logoutForm = document.querySelector('.user-dropdown-logout-form');
  if (logoutForm) {
    logoutForm.addEventListener('submit', () => {
      JetlagSession.clear();
    });
  }

  window.addEventListener('storage', (event) => {
    if (event.key !== SESSION_STORAGE_KEY) {
      return;
    }
    const headerEl = document.querySelector('header[data-auth-source="php"]');
    if (!headerEl) {
      return;
    }
    const isAuthenticated = headerEl.dataset.authenticated === '1';
    if ((event.newValue === null && isAuthenticated)
        || (event.newValue !== null && !isAuthenticated)) {
      window.location.reload();
    }
  });

  window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
      syncSessionState();
    }
  });

  syncSessionState();
}

/**
 * Initializes the user profile dropdown menu.
 */
function initUserDropdown() {
  const userMenuBtn = document.getElementById('user-menu-btn');
  const userDropdown = document.getElementById('user-dropdown');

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
}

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
  initUserDropdown();
  initAllCarousels();
  initSessionSync();
});
