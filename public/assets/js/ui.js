/**
 * Skillam — Unified UI Interactions
 * Handles Toasts, Modals, Drawers, and accessible keyboard controls.
 */
(function (global) {
  'use strict';

  function getToastContainer() {
    let container = document.querySelector('.toast-container');
    if (!container) {
      container = document.createElement('div');
      container.className = 'toast-container';
      container.setAttribute('aria-live', 'polite');
      container.setAttribute('aria-atomic', 'true');
      document.body.appendChild(container);
    }
    return container;
  }

  function toast(message, type = 'info', duration = 4000) {
    const container = getToastContainer();
    const el = document.createElement('div');
    el.className = `toast toast-${type}`;
    el.setAttribute('role', 'status');

    const text = document.createElement('span');
    text.textContent = message;

    function dismissToast(el) {
      if (!el || !el.parentNode || el.classList.contains('is-leaving')) return;
      el.classList.add('is-leaving');
      setTimeout(() => {
        if (el.parentNode) el.remove();
      }, 160);
    }

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'toast-close';
    closeBtn.setAttribute('aria-label', 'Dismiss notification');
    closeBtn.innerHTML = '&times;';
    closeBtn.addEventListener('click', () => dismissToast(el));

    el.appendChild(text);
    el.appendChild(closeBtn);
    container.appendChild(el);

    if (duration > 0) {
      setTimeout(() => dismissToast(el), duration);
    }
    return el;
  }

  let lastFocusedEl = null;

  const modal = {
    open(target) {
      const el = typeof target === 'string' ? document.querySelector(target) : target;
      if (!el) return;
      lastFocusedEl = document.activeElement;
      el.classList.add('is-open');
      el.setAttribute('aria-hidden', 'false');
      document.body.style.overflow = 'hidden';
      const focusable = el.querySelector('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
      if (focusable) focusable.focus();
    },
    close(target) {
      const el = typeof target === 'string' ? document.querySelector(target) : target;
      if (!el) return;
      el.classList.remove('is-open');
      el.setAttribute('aria-hidden', 'true');
      document.body.style.overflow = '';
      if (lastFocusedEl && typeof lastFocusedEl.focus === 'function') {
        lastFocusedEl.focus();
        lastFocusedEl = null;
      }
    }
  };

  const drawer = {
    open(drawerSelector, backdropSelector) {
      const panel = document.querySelector(drawerSelector);
      const backdrop = backdropSelector ? document.querySelector(backdropSelector) : document.querySelector('.drawer-backdrop');
      if (panel) {
        panel.classList.add('is-open');
        panel.setAttribute('aria-hidden', 'false');
      }
      if (backdrop) backdrop.classList.add('is-open');
      document.body.style.overflow = 'hidden';
    },
    close(drawerSelector, backdropSelector) {
      const panel = drawerSelector ? document.querySelector(drawerSelector) : document.querySelector('.drawer.is-open');
      const backdrop = backdropSelector ? document.querySelector(backdropSelector) : document.querySelector('.drawer-backdrop.is-open');
      if (panel) {
        panel.classList.remove('is-open');
        panel.setAttribute('aria-hidden', 'true');
      }
      if (backdrop) backdrop.classList.remove('is-open');
      document.body.style.overflow = '';
    }
  };

  document.addEventListener('click', function (e) {
    const openModalBtn = e.target.closest('[data-modal-open]');
    if (openModalBtn) {
      e.preventDefault();
      modal.open(openModalBtn.getAttribute('data-modal-open'));
      return;
    }

    const closeModalBtn = e.target.closest('[data-modal-close]');
    if (closeModalBtn) {
      e.preventDefault();
      modal.close(closeModalBtn.closest('.modal-backdrop'));
      return;
    }

    if (e.target.classList.contains('modal-backdrop') && e.target.classList.contains('is-open')) {
      modal.close(e.target);
      return;
    }

    const openDrawerBtn = e.target.closest('[data-drawer-open]');
    if (openDrawerBtn) {
      e.preventDefault();
      drawer.open(openDrawerBtn.getAttribute('data-drawer-open'));
      return;
    }

    if (e.target.closest('[data-drawer-close]') || e.target.classList.contains('drawer-backdrop')) {
      drawer.close();
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      const openModal = document.querySelector('.modal-backdrop.is-open');
      if (openModal) modal.close(openModal);
      const openDrawer = document.querySelector('.drawer.is-open');
      if (openDrawer) drawer.close();
    }
  });

  function initScrollReveals() {
    const targets = document.querySelectorAll(
      '[data-reveal], .pub-stat-card, .pub-course-card, .pub-faculty-card, .pub-gallery-item, .ems-kpi, .st-kpi, .tr-kpi, .tp-exam-item'
    );
    if (!targets.length) return;

    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced || !('IntersectionObserver' in window)) {
      targets.forEach((el) => el.classList.add('is-revealed'));
      return;
    }

    targets.forEach((el, i) => {
      if (!el.classList.contains('reveal')) {
        el.classList.add('reveal');
      }
      el.style.transitionDelay = `${Math.min((i % 4) * 55, 165)}ms`;
    });

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-revealed');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.1, rootMargin: '0px 0px -30px 0px' }
    );

    targets.forEach((el) => observer.observe(el));
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initScrollReveals);
  } else {
    initScrollReveals();
  }

  global.SkillamUI = { toast, modal, drawer, initScrollReveals };
})(window);
