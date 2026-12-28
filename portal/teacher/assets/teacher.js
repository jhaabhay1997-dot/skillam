/* Skillam Teacher Portal — Shared Client Utilities */
(function () {
  'use strict';

  const sidebar = document.getElementById('trSidebar');
  const backdrop = document.getElementById('trBackdrop');
  const menuToggle = document.getElementById('trMenuToggle');

  function closeDrawer() {
    if (sidebar) sidebar.classList.remove('open');
    if (backdrop) backdrop.classList.remove('open');
  }

  if (menuToggle && sidebar && backdrop) {
    menuToggle.addEventListener('click', () => {
      sidebar.classList.toggle('open');
      backdrop.classList.toggle('open');
    });
    backdrop.addEventListener('click', closeDrawer);
  }

  window.trCsrfToken = function () {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
  };

  window.trToast = function (msg, isError) {
    const el = document.getElementById('trToast');
    if (!el) return;
    el.textContent = msg;
    el.classList.toggle('error', Boolean(isError));
    el.classList.add('show');
    clearTimeout(window.__trToastTimer);
    window.__trToastTimer = setTimeout(() => el.classList.remove('show'), 3200);
  };

  window.trFetch = async function (url, options = {}) {
    const headers = Object.assign({}, options.headers || {});
    if (!(options.body instanceof FormData)) {
      headers['Content-Type'] = headers['Content-Type'] || 'application/json';
    }
    headers['X-CSRF-Token'] = window.trCsrfToken();

    const res = await fetch(url, Object.assign({}, options, { headers }));
    let data = {};
    try {
      data = await res.json();
    } catch (e) {
      data = { ok: false, message: 'Unexpected server response.' };
    }
    if (!res.ok || !data.ok) {
      throw new Error(data.message || 'Request failed.');
    }
    return data;
  };

  window.trEscape = function (str) {
    const d = document.createElement('div');
    d.textContent = str == null ? '' : String(str);
    return d.innerHTML;
  };
})();
