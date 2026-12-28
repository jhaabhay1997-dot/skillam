<?php
/**
 * Reusable Course Comparison Tool & Eligibility Checker
 * Requires: skillam_courses(), public_url()
 */

declare(strict_types=1);

$allCourses = $allCourses ?? skillam_courses();
$courseJson = [];
foreach ($allCourses as $c) {
    $courseJson[$c['slug']] = [
        'slug'        => $c['slug'],
        'title'       => $c['title'],
        'category'    => $c['category'],
        'tag'         => $c['tag'],
        'duration'    => $c['duration'],
        'mode'        => $c['mode'],
        'eligibility' => $c['eligibility'],
        'highlights'  => $c['highlights'],
        'careers'     => $c['careers'],
        'apply_url'   => public_url('apply.php?course=' . urlencode($c['slug'])),
        'detail_url'  => public_url('courses/detail.php?course=' . urlencode($c['slug'])),
    ];
}
?>
<!-- Eligibility Checker -->
<section id="eligibility-checker" class="pub-section">
    <div class="container">
        <div class="pub-section-head">
            <span class="pub-eyebrow"><i class="fas fa-clipboard-check"></i> Eligibility Checker</span>
            <h2 class="pub-title">Find Your <span>Best-Fit Program</span></h2>
            <p class="pub-subtitle">Answer 4 quick questions to check your eligibility and get personalized Skillam course recommendations.</p>
        </div>

        <div class="pub-grid-2" style="align-items: start;">
            <div class="card card-body">
                <form id="eligibilityForm" class="stack-md">
                    <div class="form-group">
                        <label class="form-label" for="eligEducation">Highest Education Completed</label>
                        <select id="eligEducation" class="form-select">
                            <option value="10th">10th Pass / Pursuing 10th</option>
                            <option value="12th" selected>12th Pass / Pursuing 12th</option>
                            <option value="graduate">Graduate / Post-Graduate</option>
                        </select>
                    </div>
                    <div class="pub-grid-2" style="gap: var(--space-3);">
                        <div class="form-group">
                            <label class="form-label" for="eligAge">Age Group</label>
                            <select id="eligAge" class="form-select">
                                <option value="under17">Under 17 years</option>
                                <option value="17_27" selected>17 – 27 years</option>
                                <option value="28plus">28+ years</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="eligEnglish">English Comfort Level</label>
                            <select id="eligEnglish" class="form-select">
                                <option value="beginner">Beginner</option>
                                <option value="intermediate" selected>Intermediate</option>
                                <option value="fluent">Fluent</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="eligGoal">Primary Career Goal</label>
                        <select id="eligGoal" class="form-select">
                            <option value="all">Explore All Eligible Courses</option>
                            <option value="aviation">Aviation (Cabin Crew / Ground Staff / AO-CS)</option>
                            <option value="english">Spoken English &amp; Personality Development</option>
                            <option value="computer">Computer &amp; Office IT Skills</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-wand-magic-sparkles"></i> Check My Eligibility
                    </button>
                </form>
            </div>

            <div class="card card-cream card-body">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;margin-bottom:0.75rem;">
                    <h3 style="margin:0;">Eligibility Results</h3>
                    <span class="badge badge-wine" id="eligCountBadge">Ready</span>
                </div>
                <div id="eligibilityResults" class="stack-sm">
                    <p class="form-hint" style="margin:0;">Select your profile on the left and click <strong>Check My Eligibility</strong> to see matching courses, requirements, and direct application links.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Side-by-Side Course Comparison + Full Table -->
<section id="compare" class="pub-section pub-section--beige">
    <div class="container">
        <div class="pub-section-head">
            <span class="pub-eyebrow"><i class="fas fa-scale-balanced"></i> Course Comparison Tool</span>
            <h2 class="pub-title">Compare <span>Skillam Programs</span></h2>
            <p class="pub-subtitle">Pick up to 3 courses for a side-by-side comparison, or filter the complete program matrix below.</p>
        </div>

        <!-- Side-by-Side Selector -->
        <div class="card card-body" style="margin-bottom: var(--space-6);">
            <div class="pub-grid-3" style="gap: var(--space-3); margin-bottom: var(--space-4);">
                <div class="form-group" style="margin:0;">
                    <label class="form-label" for="cmpCourse1">Course 1</label>
                    <select id="cmpCourse1" class="form-select js-cmp-select">
                        <?php $i = 0; foreach ($allCourses as $c): ?>
                            <option value="<?= Response::e($c['slug']) ?>" <?= $i === 0 ? 'selected' : '' ?>><?= Response::e($c['title']) ?></option>
                        <?php $i++; endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label" for="cmpCourse2">Course 2</label>
                    <select id="cmpCourse2" class="form-select js-cmp-select">
                        <?php $i = 0; foreach ($allCourses as $c): ?>
                            <option value="<?= Response::e($c['slug']) ?>" <?= $i === 1 ? 'selected' : '' ?>><?= Response::e($c['title']) ?></option>
                        <?php $i++; endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label" for="cmpCourse3">Course 3 (Optional)</label>
                    <select id="cmpCourse3" class="form-select js-cmp-select">
                        <option value="">-- None --</option>
                        <?php $i = 0; foreach ($allCourses as $c): ?>
                            <option value="<?= Response::e($c['slug']) ?>" <?= $i === 4 ? 'selected' : '' ?>><?= Response::e($c['title']) ?></option>
                        <?php $i++; endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table" id="sideBySideTable">
                    <thead id="sideBySideHead"></thead>
                    <tbody id="sideBySideBody"></tbody>
                </table>
            </div>
        </div>

        <div class="pub-tabs" data-filter-group="courses" data-target="#compareTable tbody tr" role="group" aria-label="Filter Comparison Table">
            <button type="button" class="pub-tab-btn is-active" data-course-cat="all">All (<?= count($allCourses) ?>)</button>
            <button type="button" class="pub-tab-btn" data-course-cat="aviation">Aviation (4)</button>
            <button type="button" class="pub-tab-btn" data-course-cat="english">English (1)</button>
            <button type="button" class="pub-tab-btn" data-course-cat="computer">Computer (2)</button>
        </div>

        <div class="table-wrap">
            <table class="table" id="compareTable">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Category</th>
                        <th>Duration</th>
                        <th>Eligibility</th>
                        <th>Mode</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allCourses as $c): ?>
                        <tr data-course-cat="<?= Response::e($c['category']) ?>">
                            <td><strong><?= Response::e($c['title']) ?></strong></td>
                            <td><span class="badge badge-wine"><?= Response::e(ucfirst($c['category'])) ?></span></td>
                            <td><?= Response::e($c['duration']) ?></td>
                            <td><?= Response::e($c['eligibility']) ?></td>
                            <td><?= Response::e($c['mode']) ?></td>
                            <td style="white-space:nowrap;">
                                <a href="<?= Response::e(public_url('courses/detail.php?course=' . $c['slug'])) ?>" class="btn btn-outline btn-sm">View</a>
                                <a href="<?= Response::e(public_url('apply.php?course=' . urlencode($c['slug']))) ?>" class="btn btn-primary btn-sm">Apply</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<script>
(function () {
    const COURSES = <?= json_encode($courseJson, JSON_UNESCAPED_SLASHES) ?>;

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    function renderComparison() {
        const slugs = ['cmpCourse1', 'cmpCourse2', 'cmpCourse3']
            .map(id => document.getElementById(id)?.value || '')
            .filter(Boolean);
        const list = slugs.map(s => COURSES[s]).filter(Boolean);
        const head = document.getElementById('sideBySideHead');
        const body = document.getElementById('sideBySideBody');
        if (!head || !body || !list.length) return;

        head.innerHTML = '<tr><th>Parameter</th>' + list.map(c => `<th>${esc(c.title)}</th>`).join('') + '</tr>';
        const rows = [
            ['Category', c => `<span class="badge badge-wine">${esc(c.tag)}</span>`],
            ['Duration', c => esc(c.duration)],
            ['Eligibility', c => esc(c.eligibility)],
            ['Training Mode', c => esc(c.mode)],
            ['Key Highlights', c => `<ul style="margin:0;padding-left:1.1rem;font-size:var(--text-xs);">${c.highlights.map(h => `<li>${esc(h)}</li>`).join('')}</ul>`],
            ['Career Roles', c => c.careers.map(r => `<span class="badge badge-gold" style="margin:0 0.25rem 0.25rem 0;">${esc(r)}</span>`).join('')],
            ['Next Step', c => `<div style="display:flex;gap:0.4rem;flex-wrap:wrap;"><a href="${esc(c.detail_url)}" class="btn btn-outline btn-sm">Syllabus</a><a href="${esc(c.apply_url)}" class="btn btn-primary btn-sm">Apply Online</a></div>`]
        ];
        body.innerHTML = rows.map(([label, fn]) =>
            `<tr><td><strong>${esc(label)}</strong></td>${list.map(c => `<td>${fn(c)}</td>`).join('')}</tr>`
        ).join('');
    }

    function evaluateEligibility() {
        const edu = document.getElementById('eligEducation')?.value || '12th';
        const age = document.getElementById('eligAge')?.value || '17_27';
        const eng = document.getElementById('eligEnglish')?.value || 'intermediate';
        const goal = document.getElementById('eligGoal')?.value || 'all';
        const box = document.getElementById('eligibilityResults');
        const badge = document.getElementById('eligCountBadge');
        if (!box) return;

        const matches = [];
        Object.values(COURSES).forEach(c => {
            if (goal !== 'all' && c.category !== goal) return;

            let status = 'Eligible';
            let statusClass = 'badge-success';
            let note = 'Meets standard program entry criteria.';

            if (c.category === 'aviation') {
                if (edu === '10th') {
                    status = 'Foundation Recommended';
                    statusClass = 'badge-warning';
                    note = 'Aviation programs require 12th Pass. You can start with Spoken English / Computer while completing 12th.';
                } else if (age === 'under17') {
                    status = 'Age Pre-Eligibility';
                    statusClass = 'badge-warning';
                    note = 'Cabin Crew & Ground Staff roles typically hire at 18+. You may begin grooming & communication prep.';
                } else if (eng === 'beginner') {
                    status = 'Eligible + English Boost';
                    statusClass = 'badge-wine';
                    note = 'Eligible for Aviation! Pair with our Spoken English module for airline interview confidence.';
                } else if (age === '28plus' && c.slug === 'cabin-crew') {
                    status = 'Ground Staff / AO-CS Best Fit';
                    statusClass = 'badge-warning';
                    note = 'Cabin Crew has airline age norms; Ground Staff & Hospitality are great fits.';
                }
            } else if (c.category === 'english') {
                note = eng === 'beginner'
                    ? 'Ideal starting point to build fluency, pronunciation, and confidence.'
                    : 'Great for advancing public speaking, GD, and interview readiness.';
            } else if (c.category === 'computer') {
                if (c.slug === 'advanced-computer' && edu === '10th') {
                    note = 'Eligible! Basic computer familiarity is helpful for Advanced Excel & Tally.';
                } else {
                    note = '100% practical lab program open to students and job seekers.';
                }
            }

            matches.push({ course: c, status, statusClass, note });
        });

        if (badge) badge.textContent = `${matches.length} Program${matches.length === 1 ? '' : 's'} Matched`;
        box.innerHTML = matches.length ? matches.map(m => `
            <div style="background:#fff;border:1px solid var(--color-border);border-radius:var(--radius-md);padding:0.85rem;">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;margin-bottom:0.35rem;">
                    <strong>${esc(m.course.title)}</strong>
                    <span class="badge ${m.statusClass}">${esc(m.status)}</span>
                </div>
                <p class="form-hint" style="margin:0 0 0.5rem;font-size:var(--text-xs);">${esc(m.note)}</p>
                <div style="display:flex;gap:0.4rem;flex-wrap:wrap;">
                    <a href="${esc(m.course.detail_url)}" class="btn btn-outline btn-sm">Details</a>
                    <a href="${esc(m.course.apply_url)}" class="btn btn-primary btn-sm">Apply Online</a>
                </div>
            </div>
        `).join('') : '<p class="form-hint">No courses matched. Try selecting "Explore All Eligible Courses".</p>';
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.js-cmp-select').forEach(sel => sel.addEventListener('change', renderComparison));
        renderComparison();

        const form = document.getElementById('eligibilityForm');
        if (form) {
            form.addEventListener('submit', e => {
                e.preventDefault();
                evaluateEligibility();
            });
            evaluateEligibility();
        }
    });
})();
</script>
