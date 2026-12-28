/* ==========================================================================
   Skillam Exam Manager Console JS
   ========================================================================== */
(function () {
  'use strict';

  const cfg = window.SKILLAM_EM_CONFIG || {};
  const apiUrl = cfg.apiUrl || '../../api/exam-manager/manage.php';
  const csrfToken = cfg.csrfToken || '';
  const contentEl = document.getElementById('emContent');
  const pendingBadge = document.getElementById('emPendingBadge');

  let state = {
    activeTab: 'exams',
    courses: [],
    exams: [],
    nextExamId: 1,
    pendingEvaluations: [],
    selectedExamId: 0,
    questions: [],
    results: [],
    assignExamId: 0,
    assignExamSearch: '',
    assignStudents: [],
    assignBatches: [],
    assignSelectedIds: new Set(),
    assignSearch: '',
    assignBatchFilter: '',
    assignStatusFilter: 'all',
    editingExam: null,
    editingQuestion: null,
    questionDefaults: {
      question_type: 'single_mcq',
      topic_tag: '',
      difficulty: 'medium',
      marks: 1,
      negative_marks: 0,
      exam_status: 'active',
    },
    examSearch: '',
    examFilter: 'all',
    examSort: 'newest',
  };

  function esc(s) {
    const d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
  }

  function showPopup(title, message, isError = false) {
    let backdrop = document.getElementById('emPopupBackdrop');
    if (!backdrop) {
      backdrop = document.createElement('div');
      backdrop.id = 'emPopupBackdrop';
      backdrop.className = 'em-modal-backdrop';
      backdrop.setAttribute('role', 'dialog');
      backdrop.setAttribute('aria-modal', 'true');
      backdrop.innerHTML = `
        <div class="em-modal">
          <div class="em-modal-icon" id="emPopupIcon"><i class="fas fa-check"></i></div>
          <h3 class="em-modal-title" id="emPopupTitle"></h3>
          <p class="em-modal-msg" id="emPopupMsg"></p>
          <button type="button" class="btn btn-primary btn-sm" id="emPopupCloseBtn">OK</button>
        </div>`;
      document.body.appendChild(backdrop);

      const close = () => backdrop.classList.remove('open');
      document.getElementById('emPopupCloseBtn').addEventListener('click', close);
      backdrop.addEventListener('click', (e) => {
        if (e.target === backdrop) close();
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && backdrop.classList.contains('open')) close();
      });
    }

    const iconEl = document.getElementById('emPopupIcon');
    iconEl.className = 'em-modal-icon' + (isError ? ' error' : '');
    iconEl.innerHTML = isError ? '<i class="fas fa-triangle-exclamation"></i>' : '<i class="fas fa-check"></i>';
    document.getElementById('emPopupTitle').textContent = title;
    document.getElementById('emPopupMsg').textContent = message;
    backdrop.classList.add('open');
    document.getElementById('emPopupCloseBtn').focus();
  }

  async function apiGet(params) {
    const qs = new URLSearchParams(params).toString();
    const res = await fetch(`${apiUrl}?${qs}`, { credentials: 'same-origin' });
    const data = await res.json();
    if (!res.ok || !data.ok) throw new Error(data.message || 'Request failed');
    return data.data;
  }

  async function apiPost(body) {
    const res = await fetch(apiUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
      body: JSON.stringify(Object.assign({ csrf_token: csrfToken }, body)),
    });
    const data = await res.json();
    if (!res.ok || !data.ok) throw new Error(data.message || 'Request failed');
    return data.data;
  }

  async function loadOverview() {
    const data = await apiGet({ action: 'overview' });
    state.courses = data.courses || [];
    state.exams = data.exams || [];
    state.nextExamId = Number(data.next_exam_id || 1);
    state.pendingEvaluations = data.pending_evaluations || [];
    if (!state.selectedExamId && state.exams.length > 0) {
      state.selectedExamId = Number(state.exams[0].ex_id);
    }
    if (pendingBadge) {
      pendingBadge.textContent = String(state.pendingEvaluations.length);
    }
    renderTab();
  }

  function renderTab() {
    if (state.activeTab === 'exams') renderExamsTab();
    else if (state.activeTab === 'questions') renderQuestionsTab();
    else if (state.activeTab === 'assign') renderAssignTab();
    else if (state.activeTab === 'evaluate') renderEvaluateTab();
    else if (state.activeTab === 'results') renderResultsTab();
  }

  function formatExamCode(exId) {
    return String(Number(exId) || 0).padStart(4, '0');
  }

  function toDtLocal(sqlDt) {
    if (!sqlDt) return '';
    return String(sqlDt).replace(' ', 'T').slice(0, 16);
  }

  function formatDt(sqlDt, fallback = '—') {
    if (!sqlDt) return fallback;
    const d = new Date(String(sqlDt).replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return String(sqlDt);
    return d.toLocaleString(undefined, {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  }

  function getExamScheduleStatus(exam) {
    if (!exam || Number(exam.is_published) !== 1) return 'closed';
    if (exam.schedule_status === 'expired') return 'expired';
    const now = Date.now();
    if (exam.scheduled_end) {
      const endDt = new Date(String(exam.scheduled_end).replace(' ', 'T'));
      if (!Number.isNaN(endDt.getTime()) && now > endDt.getTime()) return 'expired';
    }
    if (exam.scheduled_start) {
      const startDt = new Date(String(exam.scheduled_start).replace(' ', 'T'));
      if (!Number.isNaN(startDt.getTime()) && now < startDt.getTime()) return 'scheduled';
    }
    return 'running';
  }

  function isRunningOrScheduledExam(exam) {
    const status = getExamScheduleStatus(exam);
    return status === 'running' || status === 'scheduled';
  }

  function showExamDetailsModal(exam) {
    let backdrop = document.getElementById('emExamDetailBackdrop');
    if (!backdrop) {
      backdrop = document.createElement('div');
      backdrop.id = 'emExamDetailBackdrop';
      backdrop.className = 'em-modal-backdrop';
      backdrop.setAttribute('role', 'dialog');
      backdrop.setAttribute('aria-modal', 'true');
      backdrop.innerHTML = `<div class="em-modal em-modal-lg" id="emExamDetailContent"></div>`;
      document.body.appendChild(backdrop);

      backdrop.addEventListener('click', (e) => {
        if (e.target === backdrop) backdrop.classList.remove('open');
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && backdrop.classList.contains('open')) backdrop.classList.remove('open');
      });
    }

    const qCount = Number(exam.question_count || 0);
    const qDisplay = Number(exam.ex_questlimit_display || 0);
    const qReady = qCount >= qDisplay && qCount > 0;
    const isPub = Number(exam.is_published) === 1;
    const resPub = Number(exam.results_published) === 1;
    const negEnabled = Number(exam.negative_marking_enabled) === 1;
    const shuffle = Number(exam.shuffle_questions) === 1;

    const modalEl = document.getElementById('emExamDetailContent');
    modalEl.innerHTML = `
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.75rem;">
        <div>
          <span class="em-pill">${esc(exam.cou_name || 'General')}</span>
          <span class="em-pill ${isPub ? 'ok' : 'warn'}">${isPub ? 'Published' : 'Draft'}</span>
          <span class="em-pill ${resPub ? 'ok' : 'bad'}">${resPub ? 'Results Live' : 'Results Held'}</span>
          <h3 style="font-family:var(--font-serif);color:var(--color-deep-wine);margin:0.5rem 0 0.2rem;font-size:1.3rem;">
            ${esc(exam.ex_title)}
          </h3>
          <div style="font-size:0.8rem;color:var(--color-text-muted);">Exam ID ${formatExamCode(exam.ex_id)}${exam.ex_created ? ' &bull; Created ' + esc(formatDt(exam.ex_created)) : ''}</div>
        </div>
        <button type="button" class="btn btn-outline btn-sm" id="emDetailCloseX" aria-label="Close"><i class="fas fa-times"></i></button>
      </div>

      ${exam.ex_description ? `<div style="margin-top:0.85rem;padding:0.7rem 0.85rem;background:var(--color-warm-cream);border-left:3px solid var(--color-wine);border-radius:var(--radius-md);font-size:0.88rem;">${esc(exam.ex_description)}</div>` : ''}

      <div class="em-detail-grid">
        <div class="em-detail-item">
          <span>Time Limit</span>
          <strong>${exam.ex_time_limit} Minutes</strong>
        </div>
        <div class="em-detail-item">
          <span>Questions (Active / Display)</span>
          <strong>${qCount} active / ${qDisplay} shown ${qReady ? '' : '<span class="em-pill warn" style="margin-left:0.25rem;">Needs Qs</span>'}</strong>
        </div>
        <div class="em-detail-item">
          <span>Pass Percentage</span>
          <strong>${exam.pass_percentage}%</strong>
        </div>
        <div class="em-detail-item">
          <span>Marking Scheme</span>
          <strong>+${exam.default_marks} / ${negEnabled ? '-' + exam.default_negative_marks : 'No negative'}</strong>
        </div>
        <div class="em-detail-item">
          <span>Shuffle &amp; Max Attempts</span>
          <strong>${shuffle ? 'Shuffled' : 'Fixed order'} &bull; ${exam.max_attempts || 1} attempt(s)</strong>
        </div>
        <div class="em-detail-item">
          <span>Student Activity</span>
          <strong>${exam.attempt_count || 0} attempts &bull; ${exam.pending_eval_count || 0} pending evals</strong>
        </div>
        <div class="em-detail-item">
          <span>Scheduled Start</span>
          <strong>${esc(formatDt(exam.scheduled_start, 'Always Open'))}</strong>
        </div>
        <div class="em-detail-item">
          <span>Scheduled End</span>
          <strong>${esc(formatDt(exam.scheduled_end, 'No Deadline'))}</strong>
        </div>
        <div class="em-detail-item">
          <span>Result Release Time</span>
          <strong>${esc(formatDt(exam.result_release_at, 'Immediate'))}</strong>
        </div>
      </div>

      <div style="display:flex;gap:0.5rem;flex-wrap:wrap;justify-content:flex-end;margin-top:1rem;">
        <button type="button" class="btn btn-outline btn-sm" id="emDetailEditBtn"><i class="fas fa-pen"></i> Edit Exam</button>
        <button type="button" class="btn btn-outline btn-sm" id="emDetailQsBtn"><i class="fas fa-database"></i> Questions (${qCount})</button>
        ${isRunningOrScheduledExam(exam) ? `<button type="button" class="btn btn-outline btn-sm" id="emDetailAssignBtn"><i class="fas fa-user-check"></i> Assign Students (${exam.assigned_count || 0})</button>` : ''}
        <button type="button" class="btn btn-outline btn-sm" id="emDetailResBtn"><i class="fas fa-chart-column"></i> Results (${exam.attempt_count || 0})</button>
        <button type="button" class="btn btn-primary btn-sm" id="emDetailCloseBtn">Close</button>
      </div>
    `;

    const close = () => backdrop.classList.remove('open');
    document.getElementById('emDetailCloseX').addEventListener('click', close);
    document.getElementById('emDetailCloseBtn').addEventListener('click', close);
    document.getElementById('emDetailEditBtn').addEventListener('click', () => {
      close();
      state.editingExam = exam;
      renderExamsTab();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
    document.getElementById('emDetailQsBtn').addEventListener('click', () => {
      close();
      state.selectedExamId = Number(exam.ex_id);
      switchTab('questions');
    });
    const assignBtn = document.getElementById('emDetailAssignBtn');
    if (assignBtn) {
      assignBtn.addEventListener('click', () => {
        close();
        state.assignExamId = Number(exam.ex_id);
        switchTab('assign');
      });
    }
    document.getElementById('emDetailResBtn').addEventListener('click', () => {
      close();
      state.selectedExamId = Number(exam.ex_id);
      switchTab('results');
    });

    backdrop.classList.add('open');
  }

  // -------------------------------------------------------------------------
  // Tab 1: Exams & Scheduling
  // -------------------------------------------------------------------------
  function renderExamsTab() {
    const ex = state.editingExam || {
      ex_id: 0,
      cou_id: 0,
      ex_title: '',
      ex_time_limit: 30,
      ex_questlimit_display: 25,
      ex_description: '',
      is_published: 1,
      scheduled_start: '',
      scheduled_end: '',
      result_release_at: '',
      results_published: 1,
      negative_marking_enabled: 0,
      default_marks: 1,
      default_negative_marks: 0.25,
      pass_percentage: 50,
      shuffle_questions: 0,
      max_attempts: 1,
    };

    const COURSE_GROUPS = [
      { value: 'language', label: 'Language' },
      { value: 'aviation', label: 'Aviation' },
      { value: 'computer', label: 'Computer' },
    ];

    const matchedCourse = state.courses.find((c) => Number(c.cou_id) === Number(ex.cou_id));
    const selectedGroup = matchedCourse
      ? (matchedCourse.course_group || '')
      : (ex.ex_id ? (ex.course_group || '') : '');

    const courseGroupOpts = `<option value="">-- Select Course --</option>` + COURSE_GROUPS.map((g) =>
      `<option value="${g.value}" ${selectedGroup === g.value ? 'selected' : ''}>${esc(g.label)}</option>`
    ).join('');

    function buildSubcourseOpts(group, selectedCouId, fallbackName) {
      if (!group) {
        return '<option value="">-- Select Course First --</option>';
      }
      const list = state.courses.filter((c) => c.course_group === group);
      let opts = list.map((c) =>
        `<option value="${c.cou_id}" ${Number(selectedCouId) === Number(c.cou_id) ? 'selected' : ''}>${esc(c.cou_name)}</option>`
      );
      if (selectedCouId && !list.some((c) => Number(c.cou_id) === Number(selectedCouId)) && fallbackName) {
        opts.unshift(`<option value="${selectedCouId}" selected>${esc(fallbackName)}</option>`);
      }
      if (opts.length === 0) {
        return '<option value="">No subcourses available</option>';
      }
      return `<option value="">-- Select Subcourse --</option>` + opts.join('');
    }

    const subcourseOpts = buildSubcourseOpts(selectedGroup, ex.cou_id, ex.cou_name);

    const totalExams = state.exams.length;
    const publishedCount = state.exams.filter((e) => Number(e.is_published) === 1).length;
    const draftCount = totalExams - publishedCount;
    const totalAttempts = state.exams.reduce((sum, e) => sum + Number(e.attempt_count || 0), 0);
    const pendingEvalTotal = state.exams.reduce((sum, e) => sum + Number(e.pending_eval_count || 0), 0);

    function getFilteredExams() {
      const q = state.examSearch.trim().toLowerCase();
      let list = state.exams.filter((e) => {
        if (state.examFilter === 'published' && Number(e.is_published) !== 1) return false;
        if (state.examFilter === 'draft' && Number(e.is_published) !== 0) return false;
        if (state.examFilter === 'results_held' && Number(e.results_published) !== 0) return false;
        if (state.examFilter === 'pending_eval' && Number(e.pending_eval_count || 0) <= 0) return false;
        if (q) {
          const hay = `${formatExamCode(e.ex_id)} ${e.ex_title || ''} ${e.cou_name || ''} ${e.ex_description || ''}`.toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });
      if (state.examSort === 'title') {
        list = [...list].sort((a, b) => String(a.ex_title || '').localeCompare(String(b.ex_title || '')));
      } else if (state.examSort === 'attempts') {
        list = [...list].sort((a, b) => Number(b.attempt_count || 0) - Number(a.attempt_count || 0));
      }
      return list;
    }

    function buildExamRowsHtml(list) {
      if (list.length === 0) {
        return `<tr><td colspan="5" style="text-align:center;color:var(--color-text-muted);padding:1.5rem;">No examinations match your current search or filter.</td></tr>`;
      }
      return list.map((e) => {
        const qCount = Number(e.question_count || 0);
        const qDisp = Number(e.ex_questlimit_display || 0);
        const needsQs = qCount === 0 || qCount < qDisp;
        const attempts = Number(e.attempt_count || 0);
        const pendingEv = Number(e.pending_eval_count || 0);
        return `
      <tr class="em-exam-row" data-exam-row="${e.ex_id}" title="Click to view full exam details">
        <td>
          <span class="em-pill" style="margin-right:0.35rem;">${esc(formatExamCode(e.ex_id))}</span><strong>${esc(e.ex_title)}</strong>
          <div style="font-size:0.78rem;color:var(--color-text-muted);">${esc(e.cou_name || 'General')}</div>
          ${e.ex_description ? `<div style="font-size:0.75rem;color:var(--color-text-muted);margin-top:0.15rem;max-width:280px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(e.ex_description)}</div>` : ''}
        </td>
        <td>
          <div>${e.ex_time_limit} min &bull; ${qDisp} Qs (${qCount} active)</div>
          <div style="font-size:0.75rem;color:var(--color-text-muted);margin-top:0.2rem;">
            Pass: ${e.pass_percentage}% &bull; +${e.default_marks} marks
            ${needsQs ? '<span class="em-pill warn" style="margin-left:0.25rem;">Needs Qs</span>' : ''}
          </div>
        </td>
        <td>
          ${Number(e.is_published) === 1 ? '<span class="em-pill ok">Published</span>' : '<span class="em-pill warn">Draft</span>'}
          ${Number(e.negative_marking_enabled) === 1 ? `<span class="em-pill bad">-${e.default_negative_marks}</span>` : ''}
          ${Number(e.shuffle_questions) === 1 ? '<span class="em-pill">Shuffled</span>' : ''}
          <div style="font-size:0.75rem;color:var(--color-text-muted);margin-top:0.2rem;">
            ${e.scheduled_start ? 'Start: ' + esc(formatDt(e.scheduled_start)) : 'Always Open'}
            ${e.scheduled_end ? ' &bull; End: ' + esc(formatDt(e.scheduled_end)) : ''}
          </div>
        </td>
        <td>
          <div style="margin-bottom:0.3rem;">
            <span class="em-pill">${attempts} attempt${attempts === 1 ? '' : 's'}</span>
            ${pendingEv > 0 ? `<span class="em-pill warn">${pendingEv} pending eval</span>` : ''}
          </div>
          <button type="button" class="btn btn-secondary btn-sm" data-toggle-res="${e.ex_id}" data-cur="${e.results_published}">
            ${Number(e.results_published) === 1 ? '<i class="fas fa-eye"></i> Results Live' : '<i class="fas fa-eye-slash"></i> Results Held'}
          </button>
        </td>
        <td>
          <div style="display:flex;gap:0.35rem;flex-wrap:wrap;">
            <button type="button" class="btn btn-outline btn-sm" data-view-exam="${e.ex_id}"><i class="fas fa-circle-info"></i> Details</button>
            <button type="button" class="btn btn-outline btn-sm" data-edit-exam="${e.ex_id}">Edit</button>
            <button type="button" class="btn btn-outline btn-sm" data-open-qs="${e.ex_id}">Questions</button>
            <button type="button" class="btn btn-outline btn-sm" data-open-res="${e.ex_id}">Results</button>
          </div>
        </td>
      </tr>`;
      }).join('');
    }

    const filteredExams = getFilteredExams();
    const rows = buildExamRowsHtml(filteredExams);

    contentEl.innerHTML = `
      <section class="em-card">
        <h2 style="font-family:var(--font-serif);color:var(--color-deep-wine);margin:0 0 0.75rem;">
          ${ex.ex_id ? 'Edit Examination ' + formatExamCode(ex.ex_id) : 'Create New Examination'}
        </h2>
        <form id="emExamForm">
          <input type="hidden" name="exam_id" value="${ex.ex_id}">
          <div class="em-grid-2">
            <div class="em-field">
              <label>Exam ID (Auto)</label>
              <input class="em-input" type="text" value="${esc(formatExamCode(ex.ex_id || state.nextExamId))}" readonly style="background:var(--color-warm-cream);font-weight:600;color:var(--color-deep-wine);">
            </div>
            <div class="em-field">
              <label>Examination Title</label>
              <input class="em-input" name="ex_title" required value="${esc(ex.ex_title)}">
            </div>
            <div class="em-field">
              <label>Course</label>
              <select class="em-select" name="course_group" id="emCourseGroupSelect" required>${courseGroupOpts}</select>
            </div>
            <div class="em-field">
              <label>Subcourse</label>
              <select class="em-select" name="cou_id" id="emSubcourseSelect" required ${selectedGroup ? '' : 'disabled'}>${subcourseOpts}</select>
            </div>
            <div class="em-field">
              <label>Time Limit (Minutes)</label>
              <input class="em-input" type="number" min="1" name="ex_time_limit" value="${ex.ex_time_limit}">
            </div>
            <div class="em-field">
              <label>Questions to Display</label>
              <input class="em-input" type="number" min="1" name="ex_questlimit_display" value="${ex.ex_questlimit_display}">
            </div>
            <div class="em-field">
              <label>Scheduled Start (Optional)</label>
              <input class="em-input" type="datetime-local" name="scheduled_start" value="${toDtLocal(ex.scheduled_start)}">
            </div>
            <div class="em-field">
              <label>Scheduled End / Deadline (Optional)</label>
              <input class="em-input" type="datetime-local" name="scheduled_end" value="${toDtLocal(ex.scheduled_end)}">
            </div>
            <div class="em-field">
              <label>Result Release Time (Optional — hides keys before time)</label>
              <input class="em-input" type="datetime-local" name="result_release_at" value="${toDtLocal(ex.result_release_at)}">
            </div>
            <div class="em-field">
              <label>Pass Percentage (%)</label>
              <input class="em-input" type="number" step="0.5" min="0" max="100" name="pass_percentage" value="${ex.pass_percentage}">
            </div>
            <div class="em-field">
              <label>Default Marks / Question</label>
              <input class="em-input" type="number" step="0.25" min="0.25" name="default_marks" value="${ex.default_marks}">
            </div>
            <div class="em-field">
              <label>Default Negative Marks</label>
              <input class="em-input" type="number" step="0.25" min="0" name="default_negative_marks" value="${ex.default_negative_marks}">
            </div>
          </div>
          <div class="em-field" style="margin-top:0.75rem;">
            <label>Instructions / Description</label>
            <textarea class="em-textarea" name="ex_description" rows="2">${esc(ex.ex_description)}</textarea>
          </div>
          <div style="display:flex;gap:1rem;flex-wrap:wrap;margin:0.75rem 0;">
            <label><input type="checkbox" name="is_published" ${Number(ex.is_published) === 1 ? 'checked' : ''}> Published</label>
            <label><input type="checkbox" name="results_published" ${Number(ex.results_published) === 1 ? 'checked' : ''}> Results Published</label>
            <label><input type="checkbox" name="negative_marking_enabled" ${Number(ex.negative_marking_enabled) === 1 ? 'checked' : ''}> Enable Negative Marking</label>
            <label><input type="checkbox" name="shuffle_questions" ${Number(ex.shuffle_questions) === 1 ? 'checked' : ''}> Shuffle Questions</label>
          </div>
          <div style="display:flex;gap:0.5rem;">
            <button type="submit" class="btn btn-primary btn-sm">Save Examination</button>
            ${ex.ex_id ? '<button type="button" class="btn btn-secondary btn-sm" id="emCancelEditExam">Cancel Edit</button>' : ''}
          </div>
        </form>
      </section>

      <section class="em-card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;margin-bottom:0.85rem;">
          <h3 style="font-family:var(--font-serif);color:var(--color-deep-wine);margin:0;">All Examinations (${totalExams})</h3>
          <span id="emExamCountLabel" style="font-size:0.82rem;color:var(--color-text-muted);">Showing ${filteredExams.length} of ${totalExams}</span>
        </div>

        <div class="em-summary-grid">
          <button type="button" class="em-stat-card ${state.examFilter === 'all' ? 'active' : ''}" data-stat-filter="all">
            <div class="em-stat-label">Total Exams</div>
            <div class="em-stat-value">${totalExams}</div>
          </button>
          <button type="button" class="em-stat-card ${state.examFilter === 'published' ? 'active' : ''}" data-stat-filter="published">
            <div class="em-stat-label">Published</div>
            <div class="em-stat-value">${publishedCount}</div>
          </button>
          <button type="button" class="em-stat-card ${state.examFilter === 'draft' ? 'active' : ''}" data-stat-filter="draft">
            <div class="em-stat-label">Drafts</div>
            <div class="em-stat-value">${draftCount}</div>
          </button>
          <button type="button" class="em-stat-card" data-stat-sort="attempts" title="Sort by most attempts">
            <div class="em-stat-label">Total Attempts</div>
            <div class="em-stat-value">${totalAttempts}</div>
          </button>
          <button type="button" class="em-stat-card ${state.examFilter === 'pending_eval' ? 'active' : ''}" data-stat-filter="pending_eval">
            <div class="em-stat-label">Pending Evals</div>
            <div class="em-stat-value">${pendingEvalTotal}</div>
          </button>
        </div>

        <div class="em-toolbar">
          <input type="search" class="em-input" id="emExamSearchInput" placeholder="Search by exam title, course, or description..." value="${esc(state.examSearch)}">
          <select class="em-select" id="emExamFilterSelect">
            <option value="all" ${state.examFilter === 'all' ? 'selected' : ''}>All Statuses</option>
            <option value="published" ${state.examFilter === 'published' ? 'selected' : ''}>Published Only</option>
            <option value="draft" ${state.examFilter === 'draft' ? 'selected' : ''}>Drafts Only</option>
            <option value="results_held" ${state.examFilter === 'results_held' ? 'selected' : ''}>Results Held</option>
            <option value="pending_eval" ${state.examFilter === 'pending_eval' ? 'selected' : ''}>Pending Evaluation</option>
          </select>
          <select class="em-select" id="emExamSortSelect">
            <option value="newest" ${state.examSort === 'newest' ? 'selected' : ''}>Sort: Newest First</option>
            <option value="title" ${state.examSort === 'title' ? 'selected' : ''}>Sort: Title (A–Z)</option>
            <option value="attempts" ${state.examSort === 'attempts' ? 'selected' : ''}>Sort: Most Attempts</option>
          </select>
        </div>

        <div class="em-table-wrap">
          <table class="em-table">
            <thead>
              <tr><th>Title &amp; Course</th><th>Config</th><th>Schedule &amp; Status</th><th>Activity &amp; Results</th><th>Actions</th></tr>
            </thead>
            <tbody id="emExamsTbody">${rows}</tbody>
          </table>
        </div>
      </section>`;

    const courseGroupSel = document.getElementById('emCourseGroupSelect');
    const subcourseSel = document.getElementById('emSubcourseSelect');
    if (courseGroupSel && subcourseSel) {
      courseGroupSel.addEventListener('change', () => {
        const grp = courseGroupSel.value;
        subcourseSel.innerHTML = buildSubcourseOpts(grp, 0, '');
        subcourseSel.disabled = !grp;
      });
    }

    document.getElementById('emExamForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      const payload = {
        action: 'save_exam',
        exam_id: Number(fd.get('exam_id') || 0),
        cou_id: Number(fd.get('cou_id') || 0),
        ex_title: fd.get('ex_title'),
        ex_time_limit: Number(fd.get('ex_time_limit') || 30),
        ex_questlimit_display: Number(fd.get('ex_questlimit_display') || 20),
        scheduled_start: fd.get('scheduled_start') || null,
        scheduled_end: fd.get('scheduled_end') || null,
        result_release_at: fd.get('result_release_at') || null,
        pass_percentage: Number(fd.get('pass_percentage') || 50),
        default_marks: Number(fd.get('default_marks') || 1),
        default_negative_marks: Number(fd.get('default_negative_marks') || 0),
        ex_description: fd.get('ex_description'),
        is_published: !!fd.get('is_published'),
        results_published: !!fd.get('results_published'),
        negative_marking_enabled: !!fd.get('negative_marking_enabled'),
        shuffle_questions: !!fd.get('shuffle_questions'),
      };
      try {
        await apiPost(payload);
        const isUpdate = payload.exam_id > 0;
        state.editingExam = null;
        await loadOverview();
        showPopup(
          isUpdate ? 'Examination Updated' : 'Examination Created',
          isUpdate
            ? `Exam "${payload.ex_title}" has been updated.`
            : `Exam "${payload.ex_title}" has been created.`
        );
      } catch (err) {
        showPopup('Could Not Save Examination', err.message || 'An unexpected error occurred.', true);
      }
    });

    const cancelBtn = document.getElementById('emCancelEditExam');
    if (cancelBtn) cancelBtn.addEventListener('click', () => { state.editingExam = null; renderExamsTab(); });

    function bindExamRowActions() {
      const tbody = document.getElementById('emExamsTbody');
      if (!tbody) return;

      tbody.querySelectorAll('[data-exam-row]').forEach((row) => {
        row.addEventListener('click', (e) => {
          if (e.target.closest('button, a')) return;
          const id = Number(row.getAttribute('data-exam-row'));
          const exam = state.exams.find((x) => Number(x.ex_id) === id);
          if (exam) showExamDetailsModal(exam);
        });
      });

      tbody.querySelectorAll('[data-view-exam]').forEach((b) => {
        b.addEventListener('click', () => {
          const id = Number(b.getAttribute('data-view-exam'));
          const exam = state.exams.find((x) => Number(x.ex_id) === id);
          if (exam) showExamDetailsModal(exam);
        });
      });

      tbody.querySelectorAll('[data-edit-exam]').forEach((b) => {
        b.addEventListener('click', () => {
          const id = Number(b.getAttribute('data-edit-exam'));
          state.editingExam = state.exams.find((x) => Number(x.ex_id) === id) || null;
          renderExamsTab();
          window.scrollTo({ top: 0, behavior: 'smooth' });
        });
      });

      tbody.querySelectorAll('[data-toggle-res]').forEach((b) => {
        b.addEventListener('click', async () => {
          const id = Number(b.getAttribute('data-toggle-res'));
          const cur = Number(b.getAttribute('data-cur'));
          await apiPost({ action: 'toggle_results', exam_id: id, results_published: cur === 1 ? 0 : 1 });
          await loadOverview();
        });
      });

      tbody.querySelectorAll('[data-open-qs]').forEach((b) => {
        b.addEventListener('click', () => {
          state.selectedExamId = Number(b.getAttribute('data-open-qs'));
          switchTab('questions');
        });
      });

      tbody.querySelectorAll('[data-open-res]').forEach((b) => {
        b.addEventListener('click', () => {
          state.selectedExamId = Number(b.getAttribute('data-open-res'));
          switchTab('results');
        });
      });
    }

    function refreshExamTable() {
      const list = getFilteredExams();
      const tbody = document.getElementById('emExamsTbody');
      const countEl = document.getElementById('emExamCountLabel');
      if (tbody) tbody.innerHTML = buildExamRowsHtml(list);
      if (countEl) countEl.textContent = `Showing ${list.length} of ${totalExams}`;
      bindExamRowActions();
    }

    const searchInput = document.getElementById('emExamSearchInput');
    if (searchInput) {
      searchInput.addEventListener('input', (e) => {
        state.examSearch = e.target.value;
        refreshExamTable();
      });
    }

    const filterSelect = document.getElementById('emExamFilterSelect');
    if (filterSelect) {
      filterSelect.addEventListener('change', (e) => {
        state.examFilter = e.target.value;
        contentEl.querySelectorAll('[data-stat-filter]').forEach((card) => {
          card.classList.toggle('active', card.getAttribute('data-stat-filter') === state.examFilter);
        });
        refreshExamTable();
      });
    }

    const sortSelect = document.getElementById('emExamSortSelect');
    if (sortSelect) {
      sortSelect.addEventListener('change', (e) => {
        state.examSort = e.target.value;
        refreshExamTable();
      });
    }

    contentEl.querySelectorAll('[data-stat-filter]').forEach((card) => {
      card.addEventListener('click', () => {
        state.examFilter = card.getAttribute('data-stat-filter');
        if (filterSelect) filterSelect.value = state.examFilter;
        contentEl.querySelectorAll('[data-stat-filter]').forEach((c) => {
          c.classList.toggle('active', c === card);
        });
        refreshExamTable();
      });
    });

    const attemptsSortCard = contentEl.querySelector('[data-stat-sort="attempts"]');
    if (attemptsSortCard) {
      attemptsSortCard.addEventListener('click', () => {
        state.examSort = 'attempts';
        if (sortSelect) sortSelect.value = 'attempts';
        refreshExamTable();
      });
    }

    bindExamRowActions();
  }

  // -------------------------------------------------------------------------
  // Tab 2: Question Bank
  // -------------------------------------------------------------------------
  async function renderQuestionsTab() {
    if (state.selectedExamId > 0) {
      const data = await apiGet({ action: 'questions', exam_id: state.selectedExamId });
      state.questions = data.questions || [];
    }

    const d = state.questionDefaults;
    const q = state.editingQuestion || {
      eqt_id: 0,
      question_type: d.question_type,
      exam_question: '',
      exam_ch1: '',
      exam_ch2: '',
      exam_ch3: '',
      exam_ch4: '',
      exam_answer: '',
      difficulty: d.difficulty,
      topic_tag: d.topic_tag,
      marks: d.marks,
      negative_marks: d.negative_marks,
      explanation: '',
      exam_status: d.exam_status,
    };

    const examOpts = state.exams.map((e) =>
      `<option value="${e.ex_id}" ${Number(state.selectedExamId) === Number(e.ex_id) ? 'selected' : ''}>${esc(formatExamCode(e.ex_id))} ${esc(e.ex_title)} (${e.question_count} Qs)</option>`
    ).join('');

    const qRows = state.questions.map((item) => `
      <tr>
        <td>
          <strong>${esc(item.exam_question)}</strong>
          <div style="font-size:0.78rem;color:var(--color-text-muted);">
            Answer: <code>${esc(item.exam_answer || 'Manual')}</code>
          </div>
        </td>
        <td><span class="em-pill">${esc(item.question_type)}</span></td>
        <td>${esc(item.topic_tag || '—')} / ${esc(item.difficulty)}</td>
        <td>+${item.marks} / -${item.negative_marks}</td>
        <td><span class="em-pill ${item.exam_status === 'active' ? 'ok' : 'bad'}">${esc(item.exam_status)}</span></td>
        <td><button type="button" class="btn btn-outline btn-sm" data-edit-q="${item.eqt_id}">Edit</button></td>
      </tr>`).join('');

    contentEl.innerHTML = `
      <section class="em-card">
        <div class="em-field" style="max-width:440px;">
          <label>Select Examination</label>
          <select class="em-select" id="emQExamSelect">${examOpts}</select>
        </div>
      </section>

      <section class="em-card">
        <h3 style="font-family:var(--font-serif);color:var(--color-deep-wine);margin:0 0 0.75rem;">
          ${q.eqt_id ? 'Edit Question #' + q.eqt_id : 'Add Question'}
        </h3>
        <form id="emQuestionForm">
          <input type="hidden" name="eqt_id" value="${q.eqt_id}">
          <div class="em-grid-2">
            <div class="em-field">
              <label>Question Type</label>
              <select class="em-select" name="question_type">
                <option value="single_mcq" ${q.question_type === 'single_mcq' ? 'selected' : ''}>Single Choice MCQ</option>
                <option value="multi_mcq" ${q.question_type === 'multi_mcq' ? 'selected' : ''}>Multiple Choice (comma-sep answer)</option>
                <option value="true_false" ${q.question_type === 'true_false' ? 'selected' : ''}>True / False</option>
                <option value="fill_blank" ${q.question_type === 'fill_blank' ? 'selected' : ''}>Fill in the Blanks</option>
                <option value="short_answer" ${q.question_type === 'short_answer' ? 'selected' : ''}>Short Answer (Manual Eval)</option>
                <option value="descriptive" ${q.question_type === 'descriptive' ? 'selected' : ''}>Descriptive (Manual Eval)</option>
                <option value="voice_recording" ${q.question_type === 'voice_recording' ? 'selected' : ''}>Voice Recording (Manual Eval)</option>
              </select>
            </div>
            <div class="em-field">
              <label>Topic Tag</label>
              <input class="em-input" name="topic_tag" value="${esc(q.topic_tag || '')}" placeholder="e.g. Grammar, Networking">
            </div>
            <div class="em-field">
              <label>Difficulty</label>
              <select class="em-select" name="difficulty">
                <option value="easy" ${q.difficulty === 'easy' ? 'selected' : ''}>Easy</option>
                <option value="medium" ${q.difficulty === 'medium' ? 'selected' : ''}>Medium</option>
                <option value="hard" ${q.difficulty === 'hard' ? 'selected' : ''}>Hard</option>
              </select>
            </div>
            <div class="em-field">
              <label>Marks / Negative Marks</label>
              <div style="display:flex;gap:0.5rem;">
                <input class="em-input" type="number" step="0.25" name="marks" value="${q.marks}" placeholder="Marks">
                <input class="em-input" type="number" step="0.25" name="negative_marks" value="${q.negative_marks}" placeholder="Negative">
              </div>
            </div>
          </div>
          <div class="em-field" style="margin-top:0.75rem;">
            <label>Question Prompt</label>
            <textarea class="em-textarea" name="exam_question" rows="2" required>${esc(q.exam_question)}</textarea>
          </div>
          <div class="em-grid-2" id="emOptionsWrap" style="margin-top:0.75rem;">
            <div class="em-field"><label>Option A</label><input class="em-input" name="exam_ch1" data-q-opt="0" value="${esc(q.exam_ch1)}"></div>
            <div class="em-field"><label>Option B</label><input class="em-input" name="exam_ch2" data-q-opt="1" value="${esc(q.exam_ch2)}"></div>
            <div class="em-field"><label>Option C</label><input class="em-input" name="exam_ch3" data-q-opt="2" value="${esc(q.exam_ch3)}"></div>
            <div class="em-field"><label>Option D</label><input class="em-input" name="exam_ch4" data-q-opt="3" value="${esc(q.exam_ch4)}"></div>
          </div>
          <input type="hidden" name="exam_answer" id="emExamAnswerHidden" value="${esc(q.exam_answer)}">
          <div class="em-grid-2" style="margin-top:0.75rem;">
            <div class="em-field" id="emCorrectAnswerWrap"></div>
            <div class="em-field">
              <label>Status</label>
              <select class="em-select" name="exam_status">
                <option value="active" ${q.exam_status === 'active' ? 'selected' : ''}>Active</option>
                <option value="inactive" ${q.exam_status === 'inactive' ? 'selected' : ''}>Inactive</option>
              </select>
            </div>
          </div>
          <div class="em-field" style="margin-top:0.75rem;">
            <label>Answer Explanation (Shown after result release)</label>
            <input class="em-input" name="explanation" value="${esc(q.explanation || '')}">
          </div>
          <div style="display:flex;gap:0.5rem;margin-top:0.75rem;">
            <button type="submit" class="btn btn-primary btn-sm">Save Question</button>
            ${q.eqt_id ? '<button type="button" class="btn btn-secondary btn-sm" id="emCancelQ">Cancel Edit</button>' : ''}
          </div>
        </form>
      </section>

      <section class="em-card">
        <h3 style="font-family:var(--font-serif);color:var(--color-deep-wine);margin:0 0 0.75rem;">Questions (${state.questions.length})</h3>
        <div class="em-table-wrap">
          <table class="em-table">
            <thead><tr><th>Question</th><th>Type</th><th>Topic / Diff</th><th>Marks</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>${qRows || '<tr><td colspan="6">No questions yet.</td></tr>'}</tbody>
          </table>
        </div>
      </section>`;

    const qForm = document.getElementById('emQuestionForm');
    const qTypeSelect = qForm.querySelector('[name="question_type"]');
    const optionsWrap = document.getElementById('emOptionsWrap');
    const answerWrap = document.getElementById('emCorrectAnswerWrap');
    const answerHidden = document.getElementById('emExamAnswerHidden');
    const optInputs = Array.from(qForm.querySelectorAll('[data-q-opt]'));
    const optLetters = ['A', 'B', 'C', 'D'];

    function syncAnswerUi() {
      const qType = qTypeSelect.value;
      const showOptions = qType === 'single_mcq' || qType === 'multi_mcq';
      optionsWrap.style.display = showOptions ? '' : 'none';

      const filledOpts = optInputs
        .map((inp, idx) => ({ letter: optLetters[idx], text: inp.value.trim() }))
        .filter((o) => o.text !== '');

      const currentVal = answerHidden.value.trim();

      if (qType === 'single_mcq') {
        const matched = filledOpts.find((o) => o.text.toLowerCase() === currentVal.toLowerCase());
        const optsHtml = filledOpts.length
          ? `<option value="">-- Select Correct Option --</option>` + filledOpts.map((o) =>
              `<option value="${esc(o.text)}" ${matched && matched.text === o.text ? 'selected' : ''}>Option ${o.letter}: ${esc(o.text)}</option>`
            ).join('')
          : `<option value="">-- Enter options A–D above first --</option>`;

        answerWrap.innerHTML = `
          <label>Correct Answer (Select from Options)</label>
          <select class="em-select" id="emAnswerSingleSelect" required>${optsHtml}</select>`;

        const sel = document.getElementById('emAnswerSingleSelect');
        answerHidden.value = sel.value;
        sel.addEventListener('change', () => { answerHidden.value = sel.value; });
      } else if (qType === 'multi_mcq') {
        const selectedSet = new Set(
          currentVal.split(',').map((s) => s.trim().toLowerCase()).filter(Boolean)
        );
        const checksHtml = filledOpts.length
          ? filledOpts.map((o) => {
              const checked = selectedSet.has(o.text.toLowerCase()) ? 'checked' : '';
              return `<label style="display:flex;align-items:center;gap:0.45rem;font-weight:500;margin-bottom:0.35rem;cursor:pointer;">
                <input type="checkbox" class="em-multi-ans-cb" value="${esc(o.text)}" ${checked}>
                <span>Option ${o.letter}: ${esc(o.text)}</span>
              </label>`;
            }).join('')
          : `<div style="font-size:0.85rem;color:var(--color-text-muted);padding:0.45rem 0;">Enter options A–D above to select multiple correct answers.</div>`;

        answerWrap.innerHTML = `
          <label>Correct Answers (Select all that apply)</label>
          <div style="background:var(--color-warm-cream);border:1px solid var(--color-border-strong);border-radius:var(--radius-md);padding:0.55rem 0.75rem;">
            ${checksHtml}
          </div>`;

        const updateMulti = () => {
          const vals = Array.from(answerWrap.querySelectorAll('.em-multi-ans-cb:checked')).map((cb) => cb.value);
          answerHidden.value = vals.join(', ');
        };
        updateMulti();
        answerWrap.querySelectorAll('.em-multi-ans-cb').forEach((cb) => {
          cb.addEventListener('change', updateMulti);
        });
      } else if (qType === 'true_false') {
        const norm = currentVal.toLowerCase() === 'false' ? 'False' : 'True';
        answerWrap.innerHTML = `
          <label>Correct Answer (True / False)</label>
          <select class="em-select" id="emAnswerTfSelect" required>
            <option value="True" ${norm === 'True' ? 'selected' : ''}>True</option>
            <option value="False" ${norm === 'False' ? 'selected' : ''}>False</option>
          </select>`;
        const sel = document.getElementById('emAnswerTfSelect');
        answerHidden.value = sel.value;
        sel.addEventListener('change', () => { answerHidden.value = sel.value; });
      } else if (qType === 'fill_blank') {
        answerWrap.innerHTML = `
          <label>Correct Answer (Exact Text)</label>
          <input class="em-input" id="emAnswerTextInput" value="${esc(currentVal)}" placeholder="Enter the exact expected answer" required>`;
        const inp = document.getElementById('emAnswerTextInput');
        inp.addEventListener('input', () => { answerHidden.value = inp.value; });
      } else {
        answerWrap.innerHTML = `
          <label>Reference Answer (Optional — Manual Evaluation)</label>
          <input class="em-input" id="emAnswerTextInput" value="${esc(currentVal)}" placeholder="Optional grading guide (evaluated manually)">`;
        const inp = document.getElementById('emAnswerTextInput');
        inp.addEventListener('input', () => { answerHidden.value = inp.value; });
      }
    }

    qTypeSelect.addEventListener('change', syncAnswerUi);
    optInputs.forEach((inp) => inp.addEventListener('input', syncAnswerUi));
    syncAnswerUi();

    document.getElementById('emQExamSelect').addEventListener('change', (e) => {
      state.selectedExamId = Number(e.target.value);
      state.editingQuestion = null;
      renderQuestionsTab();
    });

    qForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      const qType = fd.get('question_type');
      const ans = String(fd.get('exam_answer') || '').trim();
      if ((qType === 'single_mcq' || qType === 'multi_mcq' || qType === 'true_false') && !ans) {
        showPopup('Missing Correct Answer', 'Please select at least one correct answer from the options.', true);
        return;
      }
      try {
        await apiPost({
          action: 'save_question',
          eqt_id: Number(fd.get('eqt_id') || 0),
          exam_id: state.selectedExamId,
          question_type: qType,
          topic_tag: fd.get('topic_tag'),
          difficulty: fd.get('difficulty'),
          marks: Number(fd.get('marks') || 1),
          negative_marks: Number(fd.get('negative_marks') || 0),
          exam_question: fd.get('exam_question'),
          exam_ch1: fd.get('exam_ch1'),
          exam_ch2: fd.get('exam_ch2'),
          exam_ch3: fd.get('exam_ch3'),
          exam_ch4: fd.get('exam_ch4'),
          exam_answer: ans,
          exam_status: fd.get('exam_status'),
          explanation: fd.get('explanation'),
        });
        const isUpdate = Number(fd.get('eqt_id') || 0) > 0;
        state.questionDefaults = {
          question_type: qType,
          topic_tag: String(fd.get('topic_tag') || ''),
          difficulty: String(fd.get('difficulty') || 'medium'),
          marks: Number(fd.get('marks') || 1),
          negative_marks: Number(fd.get('negative_marks') || 0),
          exam_status: String(fd.get('exam_status') || 'active'),
        };
        state.editingQuestion = null;
        await loadOverview();
        showPopup(
          isUpdate ? 'Question Updated' : 'Question Added',
          isUpdate ? 'The question has been updated.' : 'The question has been added to the exam.'
        );
      } catch (err) {
        showPopup('Could Not Save Question', err.message || 'An unexpected error occurred.', true);
      }
    });

    const cancelQ = document.getElementById('emCancelQ');
    if (cancelQ) cancelQ.addEventListener('click', () => { state.editingQuestion = null; renderQuestionsTab(); });

    contentEl.querySelectorAll('[data-edit-q]').forEach((b) => {
      b.addEventListener('click', () => {
        const id = Number(b.getAttribute('data-edit-q'));
        state.editingQuestion = state.questions.find((x) => Number(x.eqt_id) === id) || null;
        renderQuestionsTab();
        window.scrollTo({ top: 0, behavior: 'smooth' });
      });
    });
  }

  // -------------------------------------------------------------------------
  // Tab 3: Assign Students (Running or Scheduled Exams Only)
  // -------------------------------------------------------------------------
  async function renderAssignTab() {
    const activeExams = state.exams.filter(isRunningOrScheduledExam);

    if (activeExams.length === 0) {
      contentEl.innerHTML = `
        <section class="em-card">
          <h2 style="font-family:var(--font-serif);color:var(--color-deep-wine);margin:0 0 0.5rem;">
            Assign Test to Students
          </h2>
          <p style="color:var(--color-text-muted);margin:0;">
            No running or scheduled examinations are available. Closed (unpublished) and expired examinations are hidden from assignment.
          </p>
        </section>`;
      return;
    }

    if (!activeExams.some((e) => Number(e.ex_id) === Number(state.assignExamId))) {
      state.assignExamId = Number(activeExams[0].ex_id);
    }

    contentEl.innerHTML = `<div class="em-card"><i class="fas fa-spinner fa-spin"></i> Loading student assignment list...</div>`;

    let payload;
    try {
      payload = await apiGet({ action: 'exam_assignments', exam_id: state.assignExamId });
    } catch (err) {
      contentEl.innerHTML = `<div class="em-card" style="color:var(--color-danger);">Error: ${esc(err.message)}</div>`;
      return;
    }

    state.assignStudents = payload.students || [];
    state.assignBatches = payload.batches || [];
    state.assignSelectedIds = new Set(
      state.assignStudents.filter((s) => s.is_assigned).map((s) => Number(s.student_id))
    );

    function buildExamOptsHtml() {
      const q = state.assignExamSearch.trim().toLowerCase();
      const matched = q
        ? activeExams.filter((e) =>
            `${formatExamCode(e.ex_id)} ${e.ex_title || ''} ${e.cou_name || ''}`.toLowerCase().includes(q)
          )
        : activeExams;

      if (matched.length === 0) {
        return `<option value="" disabled selected>No matching examinations found</option>`;
      }

      return matched.map((e) => {
        const statusLabel = getExamScheduleStatus(e) === 'scheduled' ? 'Scheduled' : 'Running';
        return `<option value="${e.ex_id}" ${Number(state.assignExamId) === Number(e.ex_id) ? 'selected' : ''}>
          ${esc(formatExamCode(e.ex_id))} ${esc(e.ex_title)} [${statusLabel} • ${e.question_count} Qs • ${e.assigned_count || 0} assigned]
        </option>`;
      }).join('');
    }

    const examOpts = buildExamOptsHtml();

    const currentExam = activeExams.find((e) => Number(e.ex_id) === Number(state.assignExamId)) || payload.exam;
    const isScheduled = currentExam && getExamScheduleStatus(currentExam) === 'scheduled';

    const batchOpts = `<option value="">All Batches</option>` + state.assignBatches.map((b) => {
      const val = String(b.value ?? b.id ?? '');
      const lbl = b.label || (b.course_code ? `${b.batch_name} (${b.course_code})` : b.batch_name);
      return `<option value="${esc(val)}" ${String(state.assignBatchFilter) === val ? 'selected' : ''}>${esc(lbl)}</option>`;
    }).join('');

    contentEl.innerHTML = `
      <section class="em-card">
        <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:0.75rem;">
          <div class="em-field" style="flex:1;min-width:260px;">
            <label>Select Running or Scheduled Examination</label>
            <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
              <input type="text" class="em-input" id="emAssignExamSearch" placeholder="Search exam by title or course..." value="${esc(state.assignExamSearch)}" style="flex:1;min-width:180px;max-width:280px;">
              <select class="em-select" id="emAssignExamSelect" style="flex:2;min-width:220px;">${examOpts}</select>
            </div>
          </div>
          <div style="display:flex;gap:0.4rem;flex-wrap:wrap;align-items:center;">
            <span class="em-pill ${isScheduled ? 'warn' : 'ok'}">${isScheduled ? 'Scheduled' : 'Running'}</span>
            <span class="em-pill">${esc(currentExam?.cou_name || 'General')}</span>
            <span class="em-pill" id="emAssignCountPill">${state.assignSelectedIds.size} Selected</span>
          </div>
        </div>
        <div style="margin-top:0.65rem;font-size:0.82rem;color:var(--color-text-muted);">
          Window: <strong>${esc(formatDt(currentExam?.scheduled_start, 'Open Now'))}</strong>
          &rarr; <strong>${esc(formatDt(currentExam?.scheduled_end, 'No Deadline'))}</strong>
          &bull; Only published running and scheduled exams are shown here (closed and expired exams are excluded).
        </div>
      </section>

      <section class="em-card">
        <div class="em-toolbar">
          <input type="text" class="em-input" id="emAssignSearch" placeholder="Search by student name, ID, email, or phone..." value="${esc(state.assignSearch)}">
          <select class="em-select" id="emAssignBatchFilter">${batchOpts}</select>
          <select class="em-select" id="emAssignStatusFilter">
            <option value="all" ${state.assignStatusFilter === 'all' ? 'selected' : ''}>All Students</option>
            <option value="assigned" ${state.assignStatusFilter === 'assigned' ? 'selected' : ''}>Assigned Only</option>
            <option value="unassigned" ${state.assignStatusFilter === 'unassigned' ? 'selected' : ''}>Not Assigned</option>
          </select>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;margin-bottom:0.75rem;">
          <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <button type="button" class="btn btn-outline btn-sm" id="emAssignSelectAllBtn"><i class="fas fa-check-double"></i> Select All Visible</button>
            <button type="button" class="btn btn-outline btn-sm" id="emAssignDeselectAllBtn"><i class="fas fa-xmark"></i> Deselect Visible</button>
          </div>
          <button type="button" class="btn btn-primary btn-sm" id="emAssignSaveBtn"><i class="fas fa-save"></i> Save Assigned Students</button>
        </div>

        <div class="em-table-wrap">
          <table class="em-table">
            <thead>
              <tr>
                <th style="width:42px;">Pick</th>
                <th>Student</th>
                <th>Course / Batches</th>
                <th>Contact</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody id="emAssignTableBody"></tbody>
          </table>
        </div>
      </section>`;

    function getFilteredStudents() {
      const q = state.assignSearch.trim().toLowerCase();
      const batchId = String(state.assignBatchFilter || '');
      const status = state.assignStatusFilter;

      return state.assignStudents.filter((s) => {
        const sid = Number(s.student_id);
        const isChecked = state.assignSelectedIds.has(sid);
        if (status === 'assigned' && !isChecked) return false;
        if (status === 'unassigned' && isChecked) return false;
        if (batchId) {
          if (batchId.startsWith('timing:')) {
            const targetTiming = batchId.slice('timing:'.length);
            if (String(s.batch_timing || '').trim() !== targetTiming) return false;
          } else {
            const rawId = batchId.startsWith('batch:') ? batchId.slice('batch:'.length) : batchId;
            const bIds = String(s.batch_ids || '').split(',').filter(Boolean);
            if (!bIds.includes(rawId)) return false;
          }
        }
        if (q) {
          const hay = `${s.full_name || ''} ${s.user_id || ''} ${s.email || ''} ${s.phone || ''} ${s.course || ''} ${s.batch_names || ''} ${s.batch_timing || ''}`.toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });
    }

    function updateCountPill() {
      const pill = document.getElementById('emAssignCountPill');
      if (pill) pill.textContent = `${state.assignSelectedIds.size} Selected`;
    }

    function renderStudentRows() {
      const tbody = document.getElementById('emAssignTableBody');
      if (!tbody) return;
      const list = getFilteredStudents();
      if (list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="color:var(--color-text-muted);">No students match the current filter.</td></tr>';
        return;
      }
      tbody.innerHTML = list.map((s) => {
        const sid = Number(s.student_id);
        const checked = state.assignSelectedIds.has(sid);
        return `
          <tr>
            <td>
              <input type="checkbox" class="em-assign-chk" data-student-id="${sid}" ${checked ? 'checked' : ''}>
            </td>
            <td>
              <strong>${esc(s.full_name || s.user_id)}</strong>
              <div style="font-size:0.76rem;color:var(--color-text-muted);">ID: ${esc(s.user_id || '—')}</div>
            </td>
            <td>
              <div>${esc(s.course || '—')}</div>
              <div style="font-size:0.76rem;color:var(--color-text-muted);">${esc(s.batch_names || s.batch_timing || 'No active batch')}</div>
            </td>
            <td>
              <div>${esc(s.email || '—')}</div>
              <div style="font-size:0.76rem;color:var(--color-text-muted);">${esc(s.phone || '')}</div>
            </td>
            <td>
              ${checked ? '<span class="em-pill ok">Assigned</span>' : '<span class="em-pill">Not Assigned</span>'}
              ${s.has_attempted ? '<span class="em-pill warn" style="margin-left:0.25rem;">Attempted</span>' : ''}
            </td>
          </tr>`;
      }).join('');

      tbody.querySelectorAll('.em-assign-chk').forEach((chk) => {
        chk.addEventListener('change', () => {
          const sid = Number(chk.getAttribute('data-student-id'));
          if (chk.checked) state.assignSelectedIds.add(sid);
          else state.assignSelectedIds.delete(sid);
          updateCountPill();
          renderStudentRows();
        });
      });
    }

    renderStudentRows();

    document.getElementById('emAssignExamSearch').addEventListener('input', (e) => {
      state.assignExamSearch = e.target.value;
      const sel = document.getElementById('emAssignExamSelect');
      if (sel) sel.innerHTML = buildExamOptsHtml();
    });

    document.getElementById('emAssignExamSelect').addEventListener('change', (e) => {
      const nextId = Number(e.target.value);
      if (!nextId) return;
      state.assignExamId = nextId;
      renderAssignTab();
    });

    document.getElementById('emAssignSearch').addEventListener('input', (e) => {
      state.assignSearch = e.target.value;
      renderStudentRows();
    });

    document.getElementById('emAssignBatchFilter').addEventListener('change', (e) => {
      state.assignBatchFilter = e.target.value;
      renderStudentRows();
    });

    document.getElementById('emAssignStatusFilter').addEventListener('change', (e) => {
      state.assignStatusFilter = e.target.value;
      renderStudentRows();
    });

    document.getElementById('emAssignSelectAllBtn').addEventListener('click', () => {
      getFilteredStudents().forEach((s) => state.assignSelectedIds.add(Number(s.student_id)));
      updateCountPill();
      renderStudentRows();
    });

    document.getElementById('emAssignDeselectAllBtn').addEventListener('click', () => {
      getFilteredStudents().forEach((s) => state.assignSelectedIds.delete(Number(s.student_id)));
      updateCountPill();
      renderStudentRows();
    });

    document.getElementById('emAssignSaveBtn').addEventListener('click', async () => {
      const btn = document.getElementById('emAssignSaveBtn');
      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
      try {
        const res = await apiPost({
          action: 'save_assignments',
          exam_id: state.assignExamId,
          student_ids: Array.from(state.assignSelectedIds),
        });
        await loadOverview();
        showPopup(
          'Students Assigned',
          `Saved ${res.assigned_count} assigned student(s) for this examination.`
        );
      } catch (err) {
        showPopup('Assignment Failed', err.message, true);
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save"></i> Save Assigned Students';
      }
    });
  }

  // -------------------------------------------------------------------------
  // Tab 4: Descriptive & Short Answer Evaluation
  // -------------------------------------------------------------------------
  function renderEvaluateTab() {
    const items = state.pendingEvaluations.map((ev) => `
      <div class="em-card" style="background:var(--color-warm-cream);">
        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;margin-bottom:0.5rem;">
          <strong>${esc(ev.exmne_fullname)} (${esc(formatExamCode(ev.exam_id))} ${esc(ev.ex_title)})</strong>
          <span class="em-pill warn">Max Marks: ${ev.max_marks}</span>
        </div>
        <div style="font-weight:600;margin-bottom:0.4rem;">Q: ${esc(ev.exam_question)}</div>
        <div style="background:#fff;border:1px solid var(--color-border);border-radius:8px;padding:0.75rem;margin-bottom:0.75rem;white-space:pre-wrap;">
          ${ev.question_type === 'voice_recording' && ev.student_answer
            ? `<audio controls preload="metadata" src="../../${esc(ev.student_answer)}" style="width:100%;max-width:420px;"></audio>`
            : esc(ev.student_answer || 'No response')}
        </div>
        <form class="em-grade-form" data-eval-id="${ev.id}" style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
          <input class="em-input" type="number" step="0.25" min="0" max="${ev.max_marks}" name="marks_awarded" placeholder="Marks (0-${ev.max_marks})" style="width:150px;" required>
          <input class="em-input" type="text" name="feedback" placeholder="Evaluator feedback (optional)" style="flex:1;min-width:200px;">
          <button type="submit" class="btn btn-primary btn-sm">Save Grade</button>
        </form>
      </div>`).join('');

    contentEl.innerHTML = `
      <section class="em-card">
        <h2 style="font-family:var(--font-serif);color:var(--color-deep-wine);margin:0 0 0.75rem;">
          Pending Descriptive &amp; Short Answer Evaluations (${state.pendingEvaluations.length})
        </h2>
        ${items || '<p style="color:var(--color-text-muted);margin:0;">All descriptive answers have been evaluated.</p>'}
      </section>`;

    contentEl.querySelectorAll('.em-grade-form').forEach((form) => {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(form);
        await apiPost({
          action: 'grade_descriptive',
          eval_id: Number(form.getAttribute('data-eval-id')),
          marks_awarded: Number(fd.get('marks_awarded')),
          feedback: fd.get('feedback'),
        });
        await loadOverview();
      });
    });
  }

  // -------------------------------------------------------------------------
  // Tab 4: Results & CSV Export
  // -------------------------------------------------------------------------
  async function renderResultsTab() {
    if (state.selectedExamId > 0) {
      const data = await apiGet({ action: 'results', exam_id: state.selectedExamId });
      state.results = data.results || [];
    }

    const examOpts = state.exams.map((e) =>
      `<option value="${e.ex_id}" ${Number(state.selectedExamId) === Number(e.ex_id) ? 'selected' : ''}>${esc(formatExamCode(e.ex_id))} ${esc(e.ex_title)} (${e.attempt_count} attempts)</option>`
    ).join('');

    const rows = state.results.map((r) => `
      <tr>
        <td><strong>${esc(r.exmne_fullname)}</strong><div style="font-size:0.75rem;color:var(--color-text-muted);">${esc(r.exmne_email)}</div></td>
        <td>${r.obtained_marks != null ? `${r.obtained_marks} / ${r.total_marks}` : 'Legacy'}</td>
        <td>${r.percentage != null ? r.percentage + '%' : '—'}</td>
        <td>${r.correct_count ?? '—'} / ${r.incorrect_count ?? '—'} / ${r.unanswered_count ?? '—'}</td>
        <td>${r.pending_eval_count > 0 ? `<span class="em-pill warn">${r.pending_eval_count} Pending</span>` : Number(r.passed) === 1 ? '<span class="em-pill ok">PASS</span>' : r.passed === null ? '<span class="em-pill">Legacy</span>' : '<span class="em-pill bad">FAIL</span>'}</td>
      </tr>`).join('');

    contentEl.innerHTML = `
      <section class="em-card">
        <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:0.75rem;">
          <div class="em-field" style="flex:1;min-width:240px;max-width:440px;">
            <label>Select Examination</label>
            <select class="em-select" id="emRExamSelect">${examOpts}</select>
          </div>
          <a class="btn btn-primary btn-sm" href="${esc(apiUrl)}?action=export_csv&exam_id=${state.selectedExamId}">
            <i class="fas fa-file-csv"></i> Export CSV Report
          </a>
        </div>
      </section>
      <section class="em-card">
        <div class="em-table-wrap">
          <table class="em-table">
            <thead><tr><th>Examinee</th><th>Score</th><th>%</th><th>Correct / Wrong / Unans</th><th>Status</th></tr></thead>
            <tbody>${rows || '<tr><td colspan="5">No attempts recorded yet.</td></tr>'}</tbody>
          </table>
        </div>
      </section>`;

    document.getElementById('emRExamSelect').addEventListener('change', (e) => {
      state.selectedExamId = Number(e.target.value);
      renderResultsTab();
    });
  }

  function switchTab(tab) {
    state.activeTab = tab;
    document.querySelectorAll('.em-tab').forEach((b) => {
      b.classList.toggle('active', b.getAttribute('data-tab') === tab);
    });
    renderTab();
  }

  document.querySelectorAll('.em-tab').forEach((btn) => {
    btn.addEventListener('click', () => switchTab(btn.getAttribute('data-tab')));
  });

  loadOverview().catch((err) => {
    contentEl.innerHTML = `<div class="em-card">Error: ${esc(err.message)}</div>`;
  });
})();
