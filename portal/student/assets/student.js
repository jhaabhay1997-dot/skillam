/**
 * Skillam Student Portal — Shared UI & API Helpers
 */

(function () {
  'use strict';

  const sidebar = document.getElementById('stSidebar');
  const backdrop = document.getElementById('stBackdrop');
  const toggleBtn = document.getElementById('stMenuToggle');

  function closeDrawer() {
    if (sidebar) sidebar.classList.remove('open');
    if (backdrop) backdrop.classList.remove('open');
  }

  if (toggleBtn && sidebar && backdrop) {
    toggleBtn.addEventListener('click', () => {
      sidebar.classList.toggle('open');
      backdrop.classList.toggle('open');
    });
    backdrop.addEventListener('click', closeDrawer);
  }

  window.stToast = function (msg, isError = false) {
    const container = document.getElementById('stToastContainer');
    if (!container) return;
    const el = document.createElement('div');
    el.className = 'st-toast' + (isError ? ' error' : '');
    el.textContent = msg;
    container.appendChild(el);
    setTimeout(() => {
      el.remove();
    }, 3500);
  };

  window.stCsrf = function () {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
  };

  window.stPostJson = async function (url, payload) {
    const res = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': window.stCsrf(),
      },
      body: JSON.stringify(Object.assign({ csrf_token: window.stCsrf() }, payload)),
    });
    const data = await res.json();
    if (!res.ok || !data.ok) {
      throw new Error(data.message || 'Request failed');
    }
    return data;
  };
})();
