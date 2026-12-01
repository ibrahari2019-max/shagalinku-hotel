/**
 * Shagalinku Hotel — Administrative Dashboard & Workflow Controls
 */
(function () {
  'use strict';

  /* Animated Dashboard KPI Counters */
  function animateCounters() {
    const counters = document.querySelectorAll('[data-countup]');
    if (!counters.length) return;

    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    counters.forEach(function (el) {
      const target = parseFloat(el.getAttribute('data-countup') || '0');
      const isCurrency = el.getAttribute('data-currency') === 'true';
      if (reduceMotion || isNaN(target)) {
        el.textContent = isCurrency
          ? '₦' + target.toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
          : String(Math.round(target));
        return;
      }

      const duration = 550;
      const start = performance.now();

      function tick(now) {
        const progress = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - progress, 3);
        const current = target * eased;
        el.textContent = isCurrency
          ? '₦' + current.toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
          : String(Math.round(current));
        if (progress < 1) {
          requestAnimationFrame(tick);
        } else {
          el.textContent = isCurrency
            ? '₦' + target.toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
            : String(Math.round(target));
        }
      }

      requestAnimationFrame(tick);
    });
  }

  /* Responsive Admin Sidebar Drawer */
  function initAdminSidebar() {
    const toggleBtn = document.getElementById('admin-sidebar-toggle');
    const sidebar = document.getElementById('admin-sidebar');
    if (!toggleBtn || !sidebar) return;

    toggleBtn.addEventListener('click', function () {
      const isOpen = sidebar.classList.toggle('is-open');
      toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    document.addEventListener('click', function (e) {
      if (window.innerWidth <= 900 && sidebar.classList.contains('is-open')) {
        if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
          sidebar.classList.remove('is-open');
          toggleBtn.setAttribute('aria-expanded', 'false');
        }
      }
    });
  }

  /* Accessible Modal Controller (Approve / Reject / Status Confirmation) */
  function initAdminModals() {
    document.querySelectorAll('[data-open-modal]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const id = btn.getAttribute('data-open-modal');
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        const firstInput = modal.querySelector('textarea, input, button');
        if (firstInput) setTimeout(function () { firstInput.focus(); }, 60);
      });
    });

    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const modal = btn.closest('.modal-backdrop');
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
      });
    });

    document.querySelectorAll('.modal-backdrop').forEach(function (backdrop) {
      backdrop.addEventListener('click', function (e) {
        if (e.target === backdrop) {
          backdrop.classList.remove('is-open');
          backdrop.setAttribute('aria-hidden', 'true');
        }
      });
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        document.querySelectorAll('.modal-backdrop.is-open').forEach(function (m) {
          m.classList.remove('is-open');
          m.setAttribute('aria-hidden', 'true');
        });
      }
    });
  }

  /* Room Status Toggle Confirmation Dialog */
  function initConfirmForms() {
    const confirmModal = document.getElementById('confirm-action-modal');
    const confirmMessage = document.getElementById('confirm-action-message');
    const confirmProceed = document.getElementById('confirm-action-proceed');
    let pendingForm = null;

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        if (form.getAttribute('data-confirmed') === 'true') return;
        if (!confirmModal || !confirmMessage || !confirmProceed) return;
        e.preventDefault();
        pendingForm = form;
        confirmMessage.textContent = form.getAttribute('data-confirm') || 'Please confirm this action.';
        confirmModal.classList.add('is-open');
        confirmModal.setAttribute('aria-hidden', 'false');
      });
    });

    if (confirmProceed) {
      confirmProceed.addEventListener('click', function () {
        if (!pendingForm) return;
        pendingForm.setAttribute('data-confirmed', 'true');
        confirmModal.classList.remove('is-open');
        pendingForm.submit();
      });
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    animateCounters();
    initAdminSidebar();
    initAdminModals();
    initConfirmForms();
  });
})();
