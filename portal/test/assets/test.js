/* ==========================================================================
   Skillam Test Portal — Client Exam Runner, Timer Sync, Auto-Save & Results
   ========================================================================== */
(function () {
  'use strict';

  const cfg = window.SKILLAM_TEST_CONFIG || {};
  const apiUrl = cfg.apiUrl || '../../api/test/session.php';
  const csrfToken = cfg.csrfToken || '';
  const rootEl = document.getElementById('tpApp');
  const timerEl = document.getElementById('tpTimer');
  const timerValEl = document.getElementById('tpTimerVal');
  const savePillEl = document.getElementById('tpSavePill');
  const paletteToggleBtn = document.getElementById('tpPaletteToggle');
  const topTitleEl = document.getElementById('tpTopTitle');
  const topSubEl = document.getElementById('tpTopSub');

  let state = {
    mode: 'lobby', // lobby | runner | result
    session: null,
    currentIndex: 0,
    remainingSeconds: 0,
    timerInterval: null,
    heartbeatInterval: null,
    saveTimer: null,
    pendingTabSwitches: 0,
    isSubmitting: false,
    pendingSyncQueue: {}, // quest_id -> { answer_text, marked_for_review }
  };

  function esc(str) {
    const d = document.createElement('div');
    d.textContent = str == null ? '' : String(str);
    return d.innerHTML;
  }

  function formatDuration(sec) {
    const s = Math.max(0, Math.floor(sec || 0));
    const h = Math.floor(s / 3600);
    const m = Math.floor((s % 3600) / 60);
    const rem = s % 60;
    const pad = (n) => String(n).padStart(2, '0');
    return h > 0 ? `${pad(h)}:${pad(m)}:${pad(rem)}` : `${pad(m)}:${pad(rem)}`;
  }

  async function apiGet(params) {
    const qs = new URLSearchParams(params).toString();
    const res = await fetch(`${apiUrl}?${qs}`, { credentials: 'same-origin' });
    const data = await res.json();
    if (!res.ok || !data.ok) {
      throw new Error(data.message || 'Request failed');
    }
    return data.data;
  }

  async function apiPost(body) {
    const res = await fetch(apiUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrfToken,
      },
      body: JSON.stringify(Object.assign({ csrf_token: csrfToken }, body)),
    });
    const data = await res.json();
    if (!res.ok || !data.ok) {
      throw new Error(data.message || 'Request failed');
    }
    return data.data;
  }

  function setSaveStatus(status, text) {
    if (!savePillEl) return;
    savePillEl.style.display = 'inline-flex';
    savePillEl.classList.toggle('is-offline', status === 'offline' || status === 'error');
    const icon =
      status === 'saving'
        ? 'fa-spinner fa-spin'
        : status === 'offline'
        ? 'fa-wifi'
        : 'fa-cloud-check';
    savePillEl.innerHTML = `<i class="fas ${icon}" aria-hidden="true"></i> <span>${esc(text)}</span>`;
  }

  function storageKey(token) {
    return `skillam_exam_draft_${token}`;
  }

  function persistLocalDraft() {
    if (!state.session) return;
    try {
      const map = {};
      state.session.questions.forEach((q) => {
        if (q.saved_answer !== null && q.saved_answer !== undefined && q.saved_answer !== '') {
          map[q.eqt_id] = { answer: q.saved_answer, marked: !!q.marked };
        } else if (q.marked) {
          map[q.eqt_id] = { answer: null, marked: true };
        }
      });
      localStorage.setItem(storageKey(state.session.session_token), JSON.stringify({
        currentIndex: state.currentIndex,
        answers: map,
        queue: state.pendingSyncQueue,
      }));
    } catch (_) {}
  }

  function restoreLocalDraft(session) {
    try {
      const raw = localStorage.getItem(storageKey(session.session_token));
      if (!raw) return;
      const parsed = JSON.parse(raw);
      if (parsed && typeof parsed.currentIndex === 'number') {
        if (parsed.currentIndex >= 0 && parsed.currentIndex < session.questions.length) {
          state.currentIndex = parsed.currentIndex;
        }
      }
      if (parsed && parsed.queue && typeof parsed.queue === 'object') {
        state.pendingSyncQueue = parsed.queue;
        Object.keys(parsed.queue).forEach((qidStr) => {
          const q = session.questions.find((item) => String(item.eqt_id) === String(qidStr));
          if (q) {
            q.saved_answer = parsed.queue[qidStr].answer_text;
            q.marked = !!parsed.queue[qidStr].marked_for_review;
          }
        });
      }
    } catch (_) {}
  }

  function clearLocalDraft(token) {
    try {
      localStorage.removeItem(storageKey(token));
    } catch (_) {}
  }

  function stopTimers() {
    if (state.timerInterval) {
      clearInterval(state.timerInterval);
      state.timerInterval = null;
    }
    if (state.heartbeatInterval) {
      clearInterval(state.heartbeatInterval);
      state.heartbeatInterval = null;
    }
  }

  function updateTimerDisplay() {
    if (!timerEl || !timerValEl) return;
    timerValEl.textContent = formatDuration(state.remainingSeconds);
    timerEl.classList.remove('is-warning', 'is-danger');
    if (state.remainingSeconds <= 60) {
      timerEl.classList.add('is-danger');
    } else if (state.remainingSeconds <= 300) {
      timerEl.classList.add('is-warning');
    }
  }

  async function flushPendingQueue() {
    if (!state.session) return;
    const keys = Object.keys(state.pendingSyncQueue);
    if (keys.length === 0) return;

    for (const qid of keys) {
      const item = state.pendingSyncQueue[qid];
      try {
        await apiPost({
          action: 'save',
          session_token: state.session.session_token,
          quest_id: Number(qid),
          answer_text: item.answer_text,
          marked_for_review: item.marked_for_review,
        });
        delete state.pendingSyncQueue[qid];
        persistLocalDraft();
      } catch (_) {
        setSaveStatus('offline', 'Offline — queued');
        return;
      }
    }
    setSaveStatus('saved', 'Saved');
  }

  // -------------------------------------------------------------------------
  // Lobby View
  // -------------------------------------------------------------------------
  async function loadLobby() {
    stopTimers();
    state.mode = 'lobby';
    state.session = null;
    if (timerEl) timerEl.style.display = 'none';
    if (savePillEl) savePillEl.style.display = 'none';
    if (paletteToggleBtn) paletteToggleBtn.style.display = 'none';
    if (topTitleEl) topTitleEl.textContent = 'Online Examination Portal';
    if (topSubEl) topSubEl.textContent = 'Skillam EdTech Assessments';

    rootEl.innerHTML = '<div class="tp-card"><i class="fas fa-spinner fa-spin"></i> Loading examinations...</div>';

    try {
      const data = await apiGet({ action: 'list' });
      renderLobby(data);
    } catch (err) {
      rootEl.innerHTML = `<div class="tp-card"><div class="tp-badge tp-badge-danger">${esc(err.message)}</div></div>`;
    }
  }

  function renderLobby(data) {
    let html = '';

    if (data.in_progress && data.in_progress.length > 0) {
      html += `
        <section class="tp-card" style="border-color: var(--color-warning);">
          <h2 class="tp-section-title"><i class="fas fa-hourglass-half"></i> Resume Active Session</h2>
          <div class="tp-exam-grid">
            ${data.in_progress.map((s) => `
              <div class="tp-exam-item">
                <div>
                  <div class="tp-exam-item-title">${esc(s.ex_title)}</div>
                  <div class="tp-meta-row">
                    <span class="tp-badge">${esc(s.cou_name || 'General')}</span>
                    <span class="tp-badge tp-badge-warning"><i class="fas fa-clock"></i> ${formatDuration(s.remaining_seconds)} left</span>
                  </div>
                </div>
                <button class="btn btn-primary btn-sm" data-start-exam="${s.exam_id}">
                  <i class="fas fa-play"></i> Resume Exam
                </button>
              </div>
            `).join('')}
          </div>
        </section>`;
    }

    html += `<section class="tp-card">
      <h2 class="tp-section-title"><i class="fas fa-clipboard-list"></i> Available Examinations</h2>`;
    if (!data.available || data.available.length === 0) {
      html += `<p style="color:var(--color-text-muted);margin:0;">No new examinations are currently available for you.</p>`;
    } else {
      html += `<div class="tp-exam-grid">` + data.available.map((ex) => {
        const isOpen = ex.schedule_state === 'open';
        const badge = isOpen
          ? `<span class="tp-badge tp-badge-success">Open Now</span>`
          : ex.schedule_state === 'upcoming'
          ? `<span class="tp-badge tp-badge-warning">Starts ${esc(ex.scheduled_start)}</span>`
          : `<span class="tp-badge tp-badge-danger">Closed</span>`;
        const negBadge = Number(ex.negative_marking_enabled) === 1
          ? `<span class="tp-badge tp-badge-danger">Negative: -${ex.default_negative_marks}</span>`
          : `<span class="tp-badge">No Negative Marking</span>`;
        return `
          <div class="tp-exam-item">
            <div>
              <div class="tp-exam-item-title">${esc(ex.ex_title)}</div>
              <p style="font-size:0.85rem;color:var(--color-text-muted);margin:0 0 0.5rem;">${esc(ex.ex_description || '')}</p>
              <div class="tp-meta-row">
                <span class="tp-badge tp-badge-wine">${esc(ex.cou_name || 'General')}</span>
                <span class="tp-badge"><i class="fas fa-clock"></i> ${ex.ex_time_limit} min</span>
                <span class="tp-badge"><i class="fas fa-list-ol"></i> ${Math.min(ex.ex_questlimit_display || ex.active_questions, ex.active_questions)} Qs</span>
                ${negBadge}
                ${badge}
              </div>
            </div>
            <div>
              <button class="btn btn-primary btn-sm" data-start-exam="${ex.ex_id}" ${isOpen ? '' : 'disabled'}>
                <i class="fas fa-pen-to-square"></i> ${isOpen ? 'Start Exam' : 'Unavailable'}
              </button>
            </div>
          </div>`;
      }).join('') + `</div>`;
    }
    html += `</section>`;

    html += `<section class="tp-card">
      <h2 class="tp-section-title"><i class="fas fa-award"></i> Completed Examinations</h2>`;
    if (!data.completed || data.completed.length === 0) {
      html += `<p style="color:var(--color-text-muted);margin:0;">You have not completed any examinations yet.</p>`;
    } else {
      html += `<div class="tp-exam-grid">` + data.completed.map((c) => {
        const released = Number(c.results_released) === 1;
        const scoreBadge = released && c.percentage !== null
          ? `<span class="tp-badge ${Number(c.passed) === 1 ? 'tp-badge-success' : 'tp-badge-danger'}">${c.percentage}%</span>`
          : !released
          ? `<span class="tp-badge tp-badge-warning">Result Pending Release</span>`
          : `<span class="tp-badge">Completed</span>`;
        return `
          <div class="tp-exam-item">
            <div>
              <div class="tp-exam-item-title">${esc(c.ex_title)}</div>
              <div class="tp-meta-row">
                <span class="tp-badge">${esc(c.cou_name || 'General')}</span>
                ${scoreBadge}
              </div>
            </div>
            <button class="btn btn-secondary btn-sm" data-view-result="${c.exam_id}">
              <i class="fas fa-chart-bar"></i> View Result
            </button>
          </div>`;
      }).join('') + `</div>`;
    }
    html += `</section>`;

    rootEl.innerHTML = html;

    rootEl.querySelectorAll('[data-start-exam]').forEach((btn) => {
      btn.addEventListener('click', () => startExam(Number(btn.getAttribute('data-start-exam'))));
    });
    rootEl.querySelectorAll('[data-view-result]').forEach((btn) => {
      btn.addEventListener('click', () => loadResult(Number(btn.getAttribute('data-view-result'))));
    });
  }

  // -------------------------------------------------------------------------
  // Exam Runner
  // -------------------------------------------------------------------------
  async function startExam(examId) {
    rootEl.innerHTML = '<div class="tp-card"><i class="fas fa-spinner fa-spin"></i> Preparing secure exam session...</div>';
    try {
      const res = await apiPost({ action: 'start', exam_id: examId });
      if (res.expired) {
        await loadResult(examId);
        return;
      }
      initRunner(res.state);
    } catch (err) {
      rootEl.innerHTML = `
        <div class="tp-card">
          <h3 style="color:var(--color-danger);">Unable to Start Examination</h3>
          <p>${esc(err.message)}</p>
          <button class="btn btn-secondary btn-sm" id="tpBackLobby"><i class="fas fa-arrow-left"></i> Back to Exams</button>
        </div>`;
      const backBtn = document.getElementById('tpBackLobby');
      if (backBtn) backBtn.addEventListener('click', loadLobby);
    }
  }

  function initRunner(session) {
    stopTimers();
    state.mode = 'runner';
    state.session = session;
    state.currentIndex = 0;
    state.remainingSeconds = Number(session.remaining_seconds || 0);
    state.isSubmitting = false;
    state.pendingSyncQueue = {};

    restoreLocalDraft(session);
    flushPendingQueue();

    if (topTitleEl) topTitleEl.textContent = session.exam_title;
    if (topSubEl) topSubEl.textContent = session.course_name;
    if (timerEl) timerEl.style.display = 'inline-flex';
    if (paletteToggleBtn) paletteToggleBtn.style.display = '';
    setSaveStatus('saved', 'Saved');
    updateTimerDisplay();

    // Update URL cleanly without reload
    try {
      const u = new URL(window.location.href);
      u.searchParams.set('exam_id', String(session.exam_id));
      u.searchParams.delete('view');
      window.history.replaceState({}, '', u.toString());
    } catch (_) {}

    renderRunner();

    state.timerInterval = setInterval(() => {
      if (state.remainingSeconds > 0) {
        state.remainingSeconds -= 1;
        updateTimerDisplay();
        if (state.remainingSeconds <= 0) {
          handleTimeout();
        }
      }
    }, 1000);

    state.heartbeatInterval = setInterval(syncHeartbeat, 20000);
  }

  async function syncHeartbeat() {
    if (!state.session || state.mode !== 'runner' || state.isSubmitting) return;
    await flushPendingQueue();
    const delta = state.pendingTabSwitches;
    state.pendingTabSwitches = 0;
    try {
      const hb = await apiPost({
        action: 'heartbeat',
        session_token: state.session.session_token,
        tab_switch_delta: delta,
      });
      if (hb.submitted || hb.expired) {
        clearLocalDraft(state.session.session_token);
        await loadResult(state.session.exam_id);
        return;
      }
      if (typeof hb.remaining_seconds === 'number') {
        state.remainingSeconds = hb.remaining_seconds;
        updateTimerDisplay();
      }
    } catch (_) {
      state.pendingTabSwitches += delta;
      setSaveStatus('offline', 'Offline — retrying');
    }
  }

  function renderRunner() {
    const s = state.session;
    const q = s.questions[state.currentIndex];
    const total = s.questions.length;
    const pct = Math.round(((state.currentIndex + 1) / total) * 100);

    let inputHtml = '';
    if (q.question_type === 'single_mcq' || q.question_type === 'true_false') {
      const letters = ['A', 'B', 'C', 'D', 'E', 'F'];
      inputHtml = `<div class="tp-options-list">` + q.options.map((opt, idx) => {
        const selected = q.saved_answer !== null && String(q.saved_answer) === String(opt);
        return `
          <div class="tp-option-card ${selected ? 'is-selected' : ''}" role="radio" aria-checked="${selected}" tabindex="0"
               data-type="${esc(q.question_type)}" data-opt-val="${esc(opt)}">
            <span class="tp-option-marker">${letters[idx] || idx + 1}</span>
            <span class="tp-option-label">${esc(opt)}</span>
          </div>`;
      }).join('') + `</div>`;
    } else if (q.question_type === 'multi_mcq') {
      let selectedArr = [];
      try {
        const parsed = JSON.parse(q.saved_answer || '[]');
        if (Array.isArray(parsed)) selectedArr = parsed.map(String);
      } catch (_) {}
      inputHtml = `<p style="font-size:0.82rem;color:var(--color-text-muted);margin:0 0 0.5rem;">Select all applicable answers:</p>
        <div class="tp-options-list">` + q.options.map((opt) => {
        const selected = selectedArr.includes(String(opt));
        return `
          <div class="tp-option-card ${selected ? 'is-selected' : ''}" role="checkbox" aria-checked="${selected}" tabindex="0"
               data-type="multi_mcq" data-opt-val="${esc(opt)}">
            <span class="tp-option-marker">${selected ? '<i class="fas fa-check"></i>' : ''}</span>
            <span class="tp-option-label">${esc(opt)}</span>
          </div>`;
      }).join('') + `</div>`;
    } else if (q.question_type === 'fill_blank') {
      inputHtml = `
        <div style="margin-bottom:1.25rem;">
          <label for="tpTextInput" style="display:block;font-size:0.85rem;font-weight:600;margin-bottom:0.4rem;">Your Answer</label>
          <input type="text" id="tpTextInput" class="tp-text-input" placeholder="Type the missing word or phrase..." value="${esc(q.saved_answer || '')}">
        </div>`;
    } else if (q.question_type === 'voice_recording') {
      const hasAudio = !!(q.saved_answer && String(q.saved_answer).trim() !== '');
      inputHtml = `
        <div style="margin-bottom:1.25rem;padding:1rem;background:var(--color-warm-cream);border:1px solid var(--color-border);border-radius:var(--radius-lg);">
          <div style="font-size:0.85rem;font-weight:600;margin-bottom:0.6rem;">Voice Recording Answer (Manually Evaluated)</div>
          <div style="display:flex;align-items:center;gap:0.6rem;flex-wrap:wrap;margin-bottom:0.75rem;">
            <button type="button" class="btn btn-primary btn-sm" id="tpRecStartBtn"><i class="fas fa-microphone"></i> Start Recording</button>
            <button type="button" class="btn btn-secondary btn-sm" id="tpRecStopBtn" disabled><i class="fas fa-stop"></i> Stop &amp; Save</button>
            <span id="tpRecStatus" style="font-size:0.82rem;color:var(--color-text-muted);">
              ${hasAudio ? 'Recording saved' : 'Ready to record'}
            </span>
          </div>
          ${hasAudio ? `<audio controls preload="metadata" src="../../${esc(q.saved_answer)}" style="width:100%;max-width:420px;"></audio>` : ''}
        </div>`;
    } else {
      const isDesc = q.question_type === 'descriptive';
      const val = q.saved_answer || '';
      inputHtml = `
        <div style="margin-bottom:1.25rem;">
          <label for="tpTextInput" style="display:block;font-size:0.85rem;font-weight:600;margin-bottom:0.4rem;">
            ${isDesc ? 'Detailed Answer (Manually Evaluated)' : 'Short Answer'}
          </label>
          <textarea id="tpTextInput" class="tp-textarea ${isDesc ? 'is-descriptive' : ''}" placeholder="Write your response here...">${esc(val)}</textarea>
          <div id="tpCharCount" style="font-size:0.75rem;color:var(--color-text-muted);margin-top:0.3rem;">${val.length} characters</div>
        </div>`;
    }

    const negBadge = q.negative_marks > 0
      ? `<span class="tp-badge tp-badge-danger">-${q.negative_marks}</span>`
      : '';
    const topicBadge = q.topic_tag
      ? `<span class="tp-badge">${esc(q.topic_tag)}</span>`
      : '';

    const answeredCount = s.questions.filter((item) => item.saved_answer !== null && String(item.saved_answer).trim() !== '').length;
    const markedCount = s.questions.filter((item) => item.marked).length;

    const paletteButtons = s.questions.map((item, idx) => {
      const isAns = item.saved_answer !== null && String(item.saved_answer).trim() !== '';
      const cls = [
        'tp-pal-btn',
        isAns ? 'is-answered' : '',
        item.marked ? 'is-marked' : '',
        idx === state.currentIndex ? 'is-current' : '',
      ].filter(Boolean).join(' ');
      return `<button type="button" class="${cls}" data-goto-idx="${idx}" aria-label="Question ${idx + 1}">${idx + 1}</button>`;
    }).join('');

    rootEl.innerHTML = `
      <div class="tp-runner-layout">
        <section class="tp-card tp-question-stage">
          <div class="tp-progress-wrap"><div class="tp-progress-bar" style="width:${pct}%"></div></div>
          <div class="tp-q-header">
            <span class="tp-q-num">Question ${state.currentIndex + 1} of ${total}</span>
            <div style="display:flex;gap:0.35rem;flex-wrap:wrap;">
              ${topicBadge}
              <span class="tp-badge tp-badge-wine">+${q.marks} Marks</span>
              ${negBadge}
            </div>
          </div>

          <div class="tp-q-text">${esc(q.question)}</div>
          ${inputHtml}

          <div class="tp-nav-bar">
            <div class="tp-nav-group">
              <button type="button" class="btn btn-secondary btn-sm" id="tpPrevBtn" ${state.currentIndex === 0 ? 'disabled' : ''}>
                <i class="fas fa-chevron-left"></i> Previous
              </button>
              <button type="button" class="btn btn-outline btn-sm tp-btn-mark ${q.marked ? 'is-marked' : ''}" id="tpMarkBtn">
                <i class="fas fa-bookmark"></i> ${q.marked ? 'Marked' : 'Mark Review'}
              </button>
              <button type="button" class="btn btn-outline btn-sm" id="tpClearBtn">Clear</button>
            </div>
            <div class="tp-nav-group">
              ${state.currentIndex < total - 1
                ? `<button type="button" class="btn btn-primary btn-sm" id="tpNextBtn">Save &amp; Next <i class="fas fa-chevron-right"></i></button>`
                : `<button type="button" class="btn btn-primary btn-sm" id="tpOpenSubmitBtn"><i class="fas fa-paper-plane"></i> Submit Test</button>`
              }
            </div>
          </div>
        </section>

        <div class="tp-palette-backdrop" id="tpPaletteBackdrop"></div>
        <aside class="tp-palette-panel" id="tpPalettePanel" aria-label="Questions Grid">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.5rem;">
            <strong style="color:var(--color-deep-wine);">Questions Grid</strong>
            <button type="button" class="btn btn-outline btn-sm tp-mobile-only" id="tpClosePalette">Close</button>
          </div>
          <div style="font-size:0.8rem;color:var(--color-text-muted);margin-bottom:0.5rem;">
            Answered: <strong>${answeredCount}/${total}</strong> &bull; Marked: <strong>${markedCount}</strong>
          </div>
          <div class="tp-palette-grid">${paletteButtons}</div>
          <div class="tp-legend">
            <div class="tp-legend-item"><span class="tp-dot ans"></span> Answered</div>
            <div class="tp-legend-item"><span class="tp-dot"></span> Unanswered</div>
            <div class="tp-legend-item"><span class="tp-dot mrk"></span> Marked</div>
            <div class="tp-legend-item"><span class="tp-dot both"></span> Ans &amp; Marked</div>
          </div>
          <button type="button" class="btn btn-primary" style="width:100%;" id="tpPaletteSubmitBtn">
            <i class="fas fa-paper-plane"></i> Finish &amp; Submit
          </button>
        </aside>
      </div>

      <div class="tp-modal-backdrop" id="tpSubmitModal" role="dialog" aria-modal="true" aria-labelledby="tpModalTitle">
        <div class="tp-modal">
          <h3 id="tpModalTitle" style="margin:0 0 0.5rem;font-family:var(--font-serif);color:var(--color-deep-wine);">Submit Examination?</h3>
          <p style="font-size:0.9rem;color:var(--color-text-muted);margin:0 0 1rem;">
            Once submitted, you cannot change your answers. Please review your summary:
          </p>
          <div class="tp-kpi-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1rem;">
            <div class="tp-kpi"><div class="tp-kpi-label">Answered</div><div class="tp-kpi-val">${answeredCount}</div></div>
            <div class="tp-kpi"><div class="tp-kpi-label">Unanswered</div><div class="tp-kpi-val">${total - answeredCount}</div></div>
            <div class="tp-kpi"><div class="tp-kpi-label">Marked</div><div class="tp-kpi-val">${markedCount}</div></div>
          </div>
          <div style="display:flex;gap:0.5rem;justify-content:flex-end;">
            <button type="button" class="btn btn-secondary btn-sm" id="tpCancelSubmit">Review Answers</button>
            <button type="button" class="btn btn-primary btn-sm" id="tpConfirmSubmit">Confirm Submit</button>
          </div>
        </div>
      </div>`;

    bindRunnerEvents(q);
  }

  function bindRunnerEvents(q) {
    // Option card clicks
    rootEl.querySelectorAll('.tp-option-card').forEach((card) => {
      const handler = () => {
        const val = card.getAttribute('data-opt-val');
        if (q.question_type === 'multi_mcq') {
          let arr = [];
          try {
            const parsed = JSON.parse(q.saved_answer || '[]');
            if (Array.isArray(parsed)) arr = parsed.map(String);
          } catch (_) {}
          if (arr.includes(val)) {
            arr = arr.filter((x) => x !== val);
          } else {
            arr.push(val);
          }
          q.saved_answer = arr.length > 0 ? JSON.stringify(arr) : null;
        } else {
          q.saved_answer = val;
        }
        renderRunner();
        queueSave(q);
      };
      card.addEventListener('click', handler);
      card.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          handler();
        }
      });
    });

    const textInput = document.getElementById('tpTextInput');
    if (textInput) {
      textInput.addEventListener('input', () => {
        q.saved_answer = textInput.value;
        const cc = document.getElementById('tpCharCount');
        if (cc) cc.textContent = `${textInput.value.length} characters`;
        clearTimeout(state.saveTimer);
        setSaveStatus('saving', 'Saving...');
        state.saveTimer = setTimeout(() => queueSave(q), 450);
      });
    }

    const recStartBtn = document.getElementById('tpRecStartBtn');
    const recStopBtn = document.getElementById('tpRecStopBtn');
    const recStatusEl = document.getElementById('tpRecStatus');
    if (recStartBtn && recStopBtn) {
      let mediaRecorder = null;
      let chunks = [];
      let recTimer = null;
      let sec = 0;

      recStartBtn.addEventListener('click', async () => {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
          alert('Voice recording is not supported in this browser.');
          return;
        }
        try {
          const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
          chunks = [];
          const mimeType = MediaRecorder.isTypeSupported('audio/webm') ? 'audio/webm' : '';
          mediaRecorder = mimeType ? new MediaRecorder(stream, { mimeType }) : new MediaRecorder(stream);
          mediaRecorder.ondataavailable = (e) => {
            if (e.data && e.data.size > 0) chunks.push(e.data);
          };
          mediaRecorder.onstop = async () => {
            clearInterval(recTimer);
            stream.getTracks().forEach((t) => t.stop());
            if (recStatusEl) recStatusEl.textContent = 'Uploading recording...';
            setSaveStatus('saving', 'Uploading...');
            try {
              const blob = new Blob(chunks, { type: mediaRecorder.mimeType || 'audio/webm' });
              const fd = new FormData();
              fd.append('action', 'upload_audio');
              fd.append('csrf_token', csrfToken);
              fd.append('session_token', state.session.session_token);
              fd.append('quest_id', String(q.eqt_id));
              fd.append('audio', blob, 'recording.webm');
              const res = await fetch(apiUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-CSRF-Token': csrfToken },
                body: fd,
              });
              const data = await res.json();
              if (!res.ok || !data.ok) throw new Error(data.message || 'Upload failed');
              q.saved_answer = data.data.file_path;
              setSaveStatus('saved', 'Saved');
              persistLocalDraft();
              renderRunner();
            } catch (err) {
              setSaveStatus('error', 'Upload failed');
              if (recStatusEl) recStatusEl.textContent = 'Upload failed: ' + err.message;
              recStartBtn.disabled = false;
              recStopBtn.disabled = true;
            }
          };
          mediaRecorder.start();
          recStartBtn.disabled = true;
          recStopBtn.disabled = false;
          sec = 0;
          if (recStatusEl) recStatusEl.textContent = 'Recording: 00:00';
          recTimer = setInterval(() => {
            sec += 1;
            const mm = String(Math.floor(sec / 60)).padStart(2, '0');
            const ss = String(sec % 60).padStart(2, '0');
            if (recStatusEl) recStatusEl.textContent = `Recording: ${mm}:${ss}`;
          }, 1000);
        } catch (err) {
          alert('Microphone access denied or unavailable: ' + err.message);
        }
      });

      recStopBtn.addEventListener('click', () => {
        if (mediaRecorder && mediaRecorder.state === 'recording') {
          recStopBtn.disabled = true;
          mediaRecorder.stop();
        }
      });
    }

    const prevBtn = document.getElementById('tpPrevBtn');
    if (prevBtn) {
      prevBtn.addEventListener('click', () => {
        if (state.currentIndex > 0) {
          state.currentIndex -= 1;
          persistLocalDraft();
          renderRunner();
        }
      });
    }

    const nextBtn = document.getElementById('tpNextBtn');
    if (nextBtn) {
      nextBtn.addEventListener('click', () => {
        if (state.currentIndex < state.session.questions.length - 1) {
          state.currentIndex += 1;
          persistLocalDraft();
          renderRunner();
        }
      });
    }

    const markBtn = document.getElementById('tpMarkBtn');
    if (markBtn) {
      markBtn.addEventListener('click', () => {
        q.marked = !q.marked;
        renderRunner();
        queueSave(q);
      });
    }

    const clearBtn = document.getElementById('tpClearBtn');
    if (clearBtn) {
      clearBtn.addEventListener('click', () => {
        q.saved_answer = null;
        renderRunner();
        queueSave(q);
      });
    }

    rootEl.querySelectorAll('[data-goto-idx]').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.currentIndex = Number(btn.getAttribute('data-goto-idx'));
        persistLocalDraft();
        renderRunner();
      });
    });

    // Mobile palette drawer
    const panel = document.getElementById('tpPalettePanel');
    const backdrop = document.getElementById('tpPaletteBackdrop');
    const closeBtn = document.getElementById('tpClosePalette');
    const openPalette = () => {
      if (panel) {
        panel.classList.add('is-open');
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
      if (backdrop) backdrop.classList.add('is-open');
    };
    const closePalette = () => {
      if (panel) panel.classList.remove('is-open');
      if (backdrop) backdrop.classList.remove('is-open');
    };
    if (paletteToggleBtn) paletteToggleBtn.onclick = openPalette;
    if (closeBtn) closeBtn.addEventListener('click', closePalette);
    if (backdrop) backdrop.addEventListener('click', closePalette);

    // Submit modal
    const modal = document.getElementById('tpSubmitModal');
    const openSub = () => { if (modal) modal.classList.add('is-open'); };
    const closeSub = () => { if (modal) modal.classList.remove('is-open'); };
    const openBtn1 = document.getElementById('tpOpenSubmitBtn');
    const openBtn2 = document.getElementById('tpPaletteSubmitBtn');
    const cancelBtn = document.getElementById('tpCancelSubmit');
    const confirmBtn = document.getElementById('tpConfirmSubmit');

    if (openBtn1) openBtn1.addEventListener('click', openSub);
    if (openBtn2) openBtn2.addEventListener('click', openSub);
    if (cancelBtn) cancelBtn.addEventListener('click', closeSub);
    if (confirmBtn) confirmBtn.addEventListener('click', () => submitExam(false));
  }

  async function queueSave(q) {
    if (!state.session) return;
    const payload = {
      answer_text: q.saved_answer !== undefined ? q.saved_answer : null,
      marked_for_review: !!q.marked,
    };
    state.pendingSyncQueue[q.eqt_id] = payload;
    persistLocalDraft();
    setSaveStatus('saving', 'Saving...');
    try {
      const res = await apiPost({
        action: 'save',
        session_token: state.session.session_token,
        quest_id: q.eqt_id,
        answer_text: payload.answer_text,
        marked_for_review: payload.marked_for_review,
      });
      delete state.pendingSyncQueue[q.eqt_id];
      persistLocalDraft();
      if (res.expired || res.submitted) {
        clearLocalDraft(state.session.session_token);
        await loadResult(state.session.exam_id);
        return;
      }
      setSaveStatus('saved', 'Saved');
    } catch (_) {
      setSaveStatus('offline', 'Offline — saved locally');
    }
  }

  async function handleTimeout() {
    if (state.isSubmitting || !state.session) return;
    await submitExam(true);
  }

  async function submitExam(isTimeout) {
    if (state.isSubmitting || !state.session) return;
    state.isSubmitting = true;
    const confirmBtn = document.getElementById('tpConfirmSubmit');
    if (confirmBtn) {
      confirmBtn.disabled = true;
      confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
    }

    await flushPendingQueue();

    try {
      await apiPost({
        action: 'submit',
        session_token: state.session.session_token,
        is_timeout: !!isTimeout,
      });
      clearLocalDraft(state.session.session_token);
      const examId = state.session.exam_id;
      stopTimers();
      await loadResult(examId);
    } catch (err) {
      state.isSubmitting = false;
      if (confirmBtn) {
        confirmBtn.disabled = false;
        confirmBtn.textContent = 'Confirm Submit';
      }
      alert('Submission error: ' + err.message);
    }
  }

  // -------------------------------------------------------------------------
  // Results & Analytics View
  // -------------------------------------------------------------------------
  async function loadResult(examId) {
    stopTimers();
    state.mode = 'result';
    state.session = null;
    if (timerEl) timerEl.style.display = 'none';
    if (savePillEl) savePillEl.style.display = 'none';
    if (paletteToggleBtn) paletteToggleBtn.style.display = 'none';

    try {
      const u = new URL(window.location.href);
      u.searchParams.set('exam_id', String(examId));
      u.searchParams.set('view', 'result');
      window.history.replaceState({}, '', u.toString());
    } catch (_) {}

    rootEl.innerHTML = '<div class="tp-card"><i class="fas fa-spinner fa-spin"></i> Loading result scorecard...</div>';

    try {
      const r = await apiGet({ action: 'result', exam_id: examId });
      renderResult(r);
    } catch (err) {
      rootEl.innerHTML = `<div class="tp-card"><p>${esc(err.message)}</p><button class="btn btn-secondary btn-sm" id="tpResBack">Back to Exams</button></div>`;
      const b = document.getElementById('tpResBack');
      if (b) b.addEventListener('click', loadLobby);
    }
  }

  function renderResult(r) {
    if (topTitleEl) topTitleEl.textContent = r.exam_title || 'Examination Result';
    if (topSubEl) topSubEl.textContent = r.course_name || 'Scorecard';

    if (!r.results_released) {
      rootEl.innerHTML = `
        <section class="tp-card" style="text-align:center;padding:2rem 1.25rem;">
          <div class="tp-badge tp-badge-warning" style="margin-bottom:0.75rem;"><i class="fas fa-lock"></i> Results Scheduled</div>
          <h2 style="font-family:var(--font-serif);color:var(--color-deep-wine);margin-bottom:0.5rem;">Submission Recorded Successfully</h2>
          <p style="color:var(--color-text-muted);max-width:520px;margin:0 auto 1.25rem;">
            Your responses have been securely saved. Scores and answer keys will be released on
            <strong>${esc(r.result_release_at || 'announcement by your Exam Manager')}</strong>.
          </p>
          <div class="tp-kpi-grid" style="max-width:520px;margin:0 auto 1.25rem;">
            <div class="tp-kpi"><div class="tp-kpi-label">Total Qs</div><div class="tp-kpi-val">${r.total_questions ?? '—'}</div></div>
            <div class="tp-kpi"><div class="tp-kpi-label">Answered</div><div class="tp-kpi-val">${r.answered_count ?? '—'}</div></div>
            <div class="tp-kpi"><div class="tp-kpi-label">Unanswered</div><div class="tp-kpi-val">${r.unanswered_count ?? '—'}</div></div>
            <div class="tp-kpi"><div class="tp-kpi-label">Time Taken</div><div class="tp-kpi-val">${r.time_taken_seconds != null ? formatDuration(r.time_taken_seconds) : '—'}</div></div>
          </div>
          <button class="btn btn-primary btn-sm" id="tpResBack"><i class="fas fa-arrow-left"></i> Back to Examinations</button>
        </section>`;
      document.getElementById('tpResBack').addEventListener('click', loadLobby);
      return;
    }

    const statusBadge = r.pending_eval_count > 0
      ? `<span class="tp-badge tp-badge-warning">${r.pending_eval_count} Descriptive Pending Evaluation</span>`
      : r.passed
      ? `<span class="tp-badge tp-badge-success"><i class="fas fa-check-circle"></i> Passed (&ge;${r.pass_percentage}%)</span>`
      : `<span class="tp-badge tp-badge-danger"><i class="fas fa-circle-xmark"></i> Needs Improvement (&lt;${r.pass_percentage}%)</span>`;

    const topicsHtml = (r.topic_performance || []).map((t) => {
      const pct = t.max_marks > 0 ? Math.round((t.marks / t.max_marks) * 100) : 0;
      return `
        <div class="tp-topic-row">
          <div style="display:flex;justify-content:space-between;font-size:0.86rem;font-weight:600;">
            <span>${esc(t.topic)} (${t.correct}/${t.total} correct)</span>
            <span>${pct}%</span>
          </div>
          <div class="tp-topic-bar-bg"><div class="tp-topic-bar-fill" style="width:${Math.max(0, Math.min(100, pct))}%"></div></div>
        </div>`;
    }).join('');

    const historyHtml = (r.history || []).map((h) => `
      <div style="display:flex;justify-content:space-between;padding:0.45rem 0;border-bottom:1px solid var(--color-border);font-size:0.88rem;">
        <span>${esc(h.ex_title)}</span>
        <strong>${h.percentage}%</strong>
      </div>`).join('');

    const reviewHtml = (r.questions || []).map((q, i) => {
      const cls = q.evaluation_status === 'pending'
        ? 'is-pending'
        : q.is_correct === true
        ? 'is-correct'
        : q.is_correct === false
        ? 'is-incorrect'
        : '';
      return `
        <div class="tp-review-item ${cls}">
          <div style="display:flex;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;margin-bottom:0.4rem;">
            <strong>Q${i + 1}. ${esc(q.question)}</strong>
            <span class="tp-badge">${q.marks_awarded} / ${q.max_marks}</span>
          </div>
          <div style="font-size:0.86rem;display:grid;gap:0.25rem;">
            <div>Your Answer: ${q.question_type === 'voice_recording' && q.user_answer
              ? `<div style="margin-top:0.25rem;"><audio controls preload="metadata" src="../../${esc(q.user_answer)}" style="width:100%;max-width:360px;"></audio></div>`
              : `<strong>${esc(q.user_answer ?? 'Unanswered')}</strong>`}</div>
            <div>Correct Answer: <strong style="color:var(--color-success);">${esc(q.correct_answer || 'Manual Evaluation')}</strong></div>
            ${q.feedback ? `<div style="color:var(--color-wine);">Evaluator Feedback: ${esc(q.feedback)}</div>` : ''}
            ${q.explanation ? `<div style="color:var(--color-text-muted);">Explanation: ${esc(q.explanation)}</div>` : ''}
          </div>
        </div>`;
    }).join('');

    rootEl.innerHTML = `
      <section class="tp-card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;margin-bottom:1rem;">
          <div>
            <h2 class="tp-section-title" style="margin-bottom:0.2rem;">${esc(r.exam_title)}</h2>
            ${statusBadge}
          </div>
          <button class="btn btn-secondary btn-sm" id="tpResBack"><i class="fas fa-arrow-left"></i> All Exams</button>
        </div>
        <div class="tp-kpi-grid">
          <div class="tp-kpi"><div class="tp-kpi-label">Score</div><div class="tp-kpi-val">${r.obtained_marks} / ${r.total_marks}</div></div>
          <div class="tp-kpi"><div class="tp-kpi-label">Percentage</div><div class="tp-kpi-val">${r.percentage}%</div></div>
          <div class="tp-kpi"><div class="tp-kpi-label">Correct / Wrong</div><div class="tp-kpi-val">${r.correct_count} / ${r.incorrect_count}</div></div>
          <div class="tp-kpi"><div class="tp-kpi-label">Time Taken</div><div class="tp-kpi-val">${r.time_taken_seconds != null ? formatDuration(r.time_taken_seconds) : '—'}</div></div>
        </div>
        <div style="font-size:0.85rem;color:var(--color-text-muted);">
          Unanswered: <strong>${r.unanswered_count}</strong> &bull; Total Questions: <strong>${r.total_questions}</strong>
        </div>
      </section>

      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1rem;">
        <section class="tp-card">
          <h3 class="tp-section-title"><i class="fas fa-layer-group"></i> Topic Performance</h3>
          ${topicsHtml || '<p style="color:var(--color-text-muted);">No topic data.</p>'}
        </section>
        <section class="tp-card">
          <h3 class="tp-section-title"><i class="fas fa-chart-line"></i> Recent History</h3>
          ${historyHtml || '<p style="color:var(--color-text-muted);">No prior attempts.</p>'}
        </section>
      </div>

      <section class="tp-card">
        <h3 class="tp-section-title"><i class="fas fa-list-check"></i> Answer Key &amp; Review</h3>
        ${reviewHtml || '<p style="color:var(--color-text-muted);">No question breakdown available.</p>'}
      </section>

      <section class="tp-card">
        <h3 class="tp-section-title"><i class="fas fa-comment-dots"></i> Exam Feedback</h3>
        <form id="tpFeedbackForm">
          <textarea id="tpFeedbackInput" class="tp-textarea" style="min-height:90px;margin-bottom:0.75rem;" placeholder="Share your feedback on this examination..."></textarea>
          <button type="submit" class="btn btn-primary btn-sm">Submit Feedback</button>
          <span id="tpFeedbackMsg" style="margin-left:0.75rem;font-size:0.85rem;"></span>
        </form>
      </section>`;

    document.getElementById('tpResBack').addEventListener('click', loadLobby);
    document.getElementById('tpFeedbackForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const input = document.getElementById('tpFeedbackInput');
      const msg = document.getElementById('tpFeedbackMsg');
      try {
        await apiPost({ action: 'feedback', exam_id: r.exam_id, feedback: input.value });
        input.value = '';
        msg.style.color = 'var(--color-success)';
        msg.textContent = 'Feedback submitted. Thank you!';
      } catch (err) {
        msg.style.color = 'var(--color-danger)';
        msg.textContent = err.message;
      }
    });
  }

  // Track tab switches while in active runner
  document.addEventListener('visibilitychange', () => {
    if (document.hidden && state.mode === 'runner' && !state.isSubmitting) {
      state.pendingTabSwitches += 1;
    }
  });

  window.addEventListener('online', () => {
    if (state.mode === 'runner') {
      flushPendingQueue();
    }
  });

  // Boot
  const params = new URLSearchParams(window.location.search);
  const initialExamId = Number(params.get('exam_id') || 0);
  const initialView = params.get('view') || '';
  if (initialExamId > 0 && initialView === 'result') {
    loadResult(initialExamId);
  } else if (initialExamId > 0) {
    startExam(initialExamId);
  } else {
    loadLobby();
  }
})();
