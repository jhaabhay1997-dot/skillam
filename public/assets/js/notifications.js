/**
 * Skillam In-App Notification Bell & Drawer Controller
 */
(function () {
  'use strict';

  const ICONS = {
    new_enquiry: 'fa-headset',
    application_submitted: 'fa-file-signature',
    application_status_updated: 'fa-clipboard-check',
    appointment_scheduled: 'fa-calendar-check',
    assignment_posted: 'fa-list-check',
    exam_scheduled: 'fa-file-pen',
    result_published: 'fa-award'
  };

  function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, function (m) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
    });
  }

  function getCsrf() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }

  function initNotifications() {
    const root = document.querySelector('[data-notif-widget]');
    if (!root) return;

    const apiUrl = root.getAttribute('data-notif-api') || '/Skillam/api/notifications.php';
    const bellBtn = root.querySelector('.sk-notif-bell');
    const badge = root.querySelector('.sk-notif-badge');

    // Create backdrop & drawer in body
    const backdrop = document.createElement('div');
    backdrop.className = 'sk-notif-backdrop';
    const drawer = document.createElement('aside');
    drawer.className = 'sk-notif-drawer';
    drawer.setAttribute('aria-label', 'Notifications');
    drawer.innerHTML = `
      <div class="sk-notif-head">
        <h3><i class="fas fa-bell"></i> Notifications</h3>
        <div class="sk-notif-actions">
          <button type="button" class="sk-notif-markall" id="skNotifMarkAll">Mark all read</button>
          <button type="button" class="sk-notif-close" id="skNotifClose" aria-label="Close">&times;</button>
        </div>
      </div>
      <div class="sk-notif-list" id="skNotifList">
        <div class="sk-notif-empty">Loading notifications...</div>
      </div>
    `;
    document.body.appendChild(backdrop);
    document.body.appendChild(drawer);

    const listEl = drawer.querySelector('#skNotifList');
    const closeBtn = drawer.querySelector('#skNotifClose');
    const markAllBtn = drawer.querySelector('#skNotifMarkAll');

    function openDrawer() {
      backdrop.classList.add('is-open');
      drawer.classList.add('is-open');
      loadNotifications();
    }

    function closeDrawer() {
      backdrop.classList.remove('is-open');
      drawer.classList.remove('is-open');
    }

    async function loadNotifications() {
      try {
        const resp = await fetch(apiUrl, { credentials: 'same-origin' });
        const json = await resp.json();
        if (!resp.ok || !json.ok) return;
        const d = json.data || {};
        const items = d.notifications || [];
        const unread = Number(d.unread_count || 0);

        if (badge) {
          badge.textContent = unread > 99 ? '99+' : String(unread);
          badge.style.display = unread > 0 ? 'inline-block' : 'none';
        }

        if (!items.length) {
          listEl.innerHTML = '<div class="sk-notif-empty"><i class="fas fa-bell-slash" style="font-size:1.5rem;margin-bottom:0.5rem;display:block;opacity:0.5;"></i>No notifications yet.</div>';
          return;
        }

        listEl.innerHTML = items.map(function (n) {
          const icon = ICONS[n.event_type] || 'fa-bell';
          const unreadCls = Number(n.is_read) === 0 ? 'is-unread' : '';
          return `
            <div class="sk-notif-item ${unreadCls}" data-notif-id="${n.id}" data-notif-link="${esc(n.link_url || '')}">
              <div class="sk-notif-icon"><i class="fas ${icon}"></i></div>
              <div style="flex:1;min-width:0;">
                <div class="sk-notif-title">${esc(n.title)}</div>
                <div class="sk-notif-msg">${esc(n.message)}</div>
                <div class="sk-notif-time">${esc(n.created_at)}</div>
              </div>
            </div>
          `;
        }).join('');
      } catch (e) {
        // Silent fail on background poll
      }
    }

    async function markRead(id) {
      await fetch(apiUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': getCsrf() },
        body: JSON.stringify({ action: 'mark_read', id: id })
      });
    }

    if (bellBtn) bellBtn.addEventListener('click', openDrawer);
    backdrop.addEventListener('click', closeDrawer);
    if (closeBtn) closeBtn.addEventListener('click', closeDrawer);

    if (markAllBtn) {
      markAllBtn.addEventListener('click', async function () {
        await fetch(apiUrl, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': getCsrf() },
          body: JSON.stringify({ action: 'mark_all_read' })
        });
        loadNotifications();
      });
    }

    listEl.addEventListener('click', async function (e) {
      const item = e.target.closest('.sk-notif-item');
      if (!item) return;
      const id = Number(item.getAttribute('data-notif-id') || 0);
      const link = item.getAttribute('data-notif-link') || '';
      if (id > 0 && item.classList.contains('is-unread')) {
        await markRead(id);
        item.classList.remove('is-unread');
      }
      if (link) {
        window.location.href = link;
      } else {
        loadNotifications();
      }
    });

    loadNotifications();
    setInterval(loadNotifications, 60000);
  }

  document.addEventListener('DOMContentLoaded', initNotifications);
})();
