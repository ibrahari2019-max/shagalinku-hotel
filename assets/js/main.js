/**
 * Shagalinku Hotel — Core Public UI, Animations, Drawers, Accordions & Toasts
 */
(function () {
  'use strict';

  /* Toast Notification System */
  function ensureToastContainer() {
    let container = document.getElementById('toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      container.className = 'toast-container';
      container.setAttribute('aria-live', 'polite');
      document.body.appendChild(container);
    }
    return container;
  }

  window.ShagalinkuToast = function (message, type) {
    const container = ensureToastContainer();
    const toast = document.createElement('div');
    toast.className = 'toast ' + (type === 'error' ? 'toast--error' : type === 'success' ? 'toast--success' : '');
    toast.setAttribute('role', 'status');

    const text = document.createElement('span');
    text.textContent = message;

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.setAttribute('aria-label', 'Dismiss notification');
    closeBtn.textContent = '×';
    closeBtn.style.cssText = 'border:none;background:none;font-size:18px;line-height:1;cursor:pointer;color:inherit;padding:0 2px;';

    toast.appendChild(text);
    toast.appendChild(closeBtn);
    container.appendChild(toast);

    requestAnimationFrame(function () {
      toast.classList.add('is-visible');
    });

    function dismiss() {
      toast.classList.remove('is-visible');
      setTimeout(function () {
        toast.remove();
      }, 260);
    }

    closeBtn.addEventListener('click', dismiss);
    setTimeout(dismiss, 4500);
  };

  /* IntersectionObserver Scroll Reveals (zero-latency for above-the-fold elements) */
  function initScrollReveals() {
    const targets = document.querySelectorAll('[data-animate], [data-stagger]');
    if (!targets.length) return;

    const belowFold = [];
    targets.forEach(function (el) {
      const rect = el.getBoundingClientRect();
      if (rect.top < window.innerHeight * 0.96) {
        el.classList.add('is-visible');
      } else {
        belowFold.push(el);
      }
    });

    document.documentElement.classList.add('js-motion-ready');

    if (!belowFold.length) return;
    if (!('IntersectionObserver' in window)) {
      belowFold.forEach(function (el) { el.classList.add('is-visible'); });
      return;
    }

    const observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -30px 0px' });

    belowFold.forEach(function (el) {
      observer.observe(el);
    });
  }

  /* Mobile Navigation Drawer */
  function initMobileMenu() {
    const openBtn = document.getElementById('mobile-menu-open');
    const drawer = document.getElementById('mobile-drawer');
    const closeBtn = document.getElementById('mobile-menu-close');
    if (!openBtn || !drawer) return;

    function openDrawer() {
      drawer.classList.add('is-open');
      drawer.setAttribute('aria-hidden', 'false');
      openBtn.setAttribute('aria-expanded', 'true');
      document.body.style.overflow = 'hidden';
    }

    function closeDrawer() {
      drawer.classList.remove('is-open');
      drawer.setAttribute('aria-hidden', 'true');
      openBtn.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = '';
    }

    openBtn.addEventListener('click', openDrawer);
    if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
    drawer.addEventListener('click', function (e) {
      if (e.target === drawer) closeDrawer();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
        closeDrawer();
      }
    });
  }

  /* Room Gallery Thumbnail Switcher */
  function initGallery() {
    const mainImg = document.getElementById('gallery-main-img');
    const thumbs = document.querySelectorAll('.gallery-thumb');
    if (!mainImg || !thumbs.length) return;

    thumbs.forEach(function (btn) {
      btn.addEventListener('click', function () {
        const src = btn.getAttribute('data-image');
        const alt = btn.getAttribute('data-alt') || mainImg.alt;
        if (src) {
          mainImg.src = src;
          mainImg.alt = alt;
          thumbs.forEach(function (t) { t.classList.remove('is-active'); });
          btn.classList.add('is-active');
        }
      });
    });
  }

  /* Accordions */
  function initAccordions() {
    document.querySelectorAll('.accordion-trigger').forEach(function (trigger) {
      trigger.addEventListener('click', function () {
        const item = trigger.closest('.accordion-item');
        if (!item) return;
        const expanded = item.classList.toggle('is-open');
        trigger.setAttribute('aria-expanded', expanded ? 'true' : 'false');
      });
    });
  }

  /* Copy Buttons */
  function initCopyButtons() {
    document.querySelectorAll('[data-copy-target]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const targetId = btn.getAttribute('data-copy-target');
        const targetEl = document.getElementById(targetId);
        if (!targetEl) return;
        const value = targetEl.textContent.trim();
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(value).then(function () {
            window.ShagalinkuToast('Copied: ' + value, 'success');
          }).catch(function () {
            window.ShagalinkuToast('Copied to clipboard: ' + value, 'success');
          });
        } else {
          const temp = document.createElement('textarea');
          temp.value = value;
          document.body.appendChild(temp);
          temp.select();
          document.execCommand('copy');
          temp.remove();
          window.ShagalinkuToast('Copied: ' + value, 'success');
        }
      });
    });
  }

  /* Server-Queued Flash Toasts */
  function initFlashToasts() {
    const container = document.getElementById('server-flash-data');
    if (!container) return;
    try {
      const items = JSON.parse(container.textContent || '[]');
      if (Array.isArray(items)) {
        items.forEach(function (item) {
          if (item && item.message) {
            window.ShagalinkuToast(item.message, item.type || 'success');
          }
        });
      }
    } catch (_) {}
  }

  /* Generic Form Submit Loading Feedback */
  function initFormSubmitFeedback() {
    document.querySelectorAll('form[data-loading-submit]').forEach(function (form) {
      form.addEventListener('submit', function () {
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn && form.checkValidity()) {
          submitBtn.classList.add('is-loading');
        }
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initScrollReveals();
    initMobileMenu();
    initGallery();
    initAccordions();
    initCopyButtons();
    initFlashToasts();
    initFormSubmitFeedback();
  });
})();
