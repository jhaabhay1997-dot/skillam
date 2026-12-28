/**
 * Skillam Admin EMS — Shared Client Helpers
 */
(function () {
  'use strict';

  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const CSRF_TOKEN = csrfMeta ? csrfMeta.getAttribute('content') : '';

  window.AdminEMS = {
    csrfToken: CSRF_TOKEN,

    esc(value) {
      const div = document.createElement('div');
      div.textContent = value == null ? '' : String(value);
      return div.innerHTML;
    },

    async api(url, options = {}) {
      const opts = { ...options };
      opts.headers = { ...(options.headers || {}) };
      if (CSRF_TOKEN) {
        opts.headers['X-CSRF-Token'] = CSRF_TOKEN;
      }
      if (opts.body && !(opts.body instanceof FormData) && typeof opts.body === 'object') {
        opts.headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify(opts.body);
      }
      const res = await fetch(url, opts);
      const data = await res.json().catch(() => ({ ok: false, message: 'Invalid server response' }));
      if (!res.ok || data.ok === false) {
        throw new Error(data.message || `Request failed (${res.status})`);
      }
      return data;
    },

    toast(message, type = 'info') {
      let wrap = document.getElementById('emsToastWrap');
      if (!wrap) {
        wrap = document.createElement('div');
        wrap.id = 'emsToastWrap';
        wrap.className = 'ems-toast-wrap';
        document.body.appendChild(wrap);
      }
      const el = document.createElement('div');
      el.className = `ems-toast ${type}`;
      el.textContent = message;
      wrap.appendChild(el);
      setTimeout(() => el.remove(), 3800);
    },

    openDrawer(id) {
      const el = document.getElementById(id);
      if (el) el.classList.add('open');
    },

    closeDrawer(id) {
      const el = document.getElementById(id);
      if (el) el.classList.remove('open');
    },
  };

  // Sidebar drawer (mobile) & collapsible rail (desktop)
  document.addEventListener('DOMContentLoaded', () => {
    const shell = document.querySelector('.ems-shell');
    const sidebar = document.getElementById('emsSidebar');
    const backdrop = document.getElementById('emsBackdrop');
    const toggleBtn = document.getElementById('emsMenuToggle');
    const STORAGE_KEY = 'skillam_ems_sidebar_collapsed';

    if (shell && localStorage.getItem(STORAGE_KEY) === '1') {
      shell.classList.add('is-sidebar-collapsed');
    }

    const closeSidebar = () => {
      if (sidebar) sidebar.classList.remove('open');
      if (backdrop) backdrop.classList.remove('open');
    };

    if (toggleBtn && sidebar && backdrop) {
      toggleBtn.addEventListener('click', () => {
        if (window.innerWidth >= 992 && shell) {
          const collapsed = shell.classList.toggle('is-sidebar-collapsed');
          localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
        } else {
          sidebar.classList.toggle('open');
          backdrop.classList.toggle('open');
        }
      });
      backdrop.addEventListener('click', closeSidebar);
    }

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        closeSidebar();
        document.querySelectorAll('.ems-drawer-overlay.open').forEach((d) => d.classList.remove('open'));
      }
    });
  });
})();
