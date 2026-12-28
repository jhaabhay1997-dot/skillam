<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_render_header('Users & Role Management', 'users');
?>

<style>
.u-filter-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 1rem;
}

.u-role-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
}

.u-role-tab {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.45rem 0.85rem;
    border-radius: var(--radius-pill);
    border: 1px solid var(--color-border);
    background: var(--color-warm-cream);
    color: var(--color-charcoal);
    font-family: inherit;
    font-size: var(--text-xs);
    font-weight: 600;
    cursor: pointer;
    transition: all var(--duration-fast);
}

.u-role-tab:hover {
    border-color: var(--color-wine);
    color: var(--color-wine);
}

.u-role-tab.is-active {
    background: var(--color-wine);
    border-color: var(--color-wine);
    color: var(--color-white);
}

.u-role-tab-count {
    padding: 0.1rem 0.45rem;
    border-radius: var(--radius-pill);
    background: rgba(0, 0, 0, 0.08);
    font-size: 0.7rem;
}

.u-role-tab.is-active .u-role-tab-count {
    background: rgba(255, 255, 255, 0.22);
    color: var(--color-white);
}

.u-search-wrap {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex: 1 1 260px;
    max-width: 360px;
}

.u-uid-code {
    display: inline-block;
    font-family: var(--font-mono);
    font-size: var(--text-xs);
    font-weight: 600;
    padding: 0.2rem 0.5rem;
    border-radius: var(--radius-sm);
    background: var(--color-light-beige);
    color: var(--color-deep-wine);
    border: 1px solid var(--color-border);
}

.u-avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: var(--color-wine-tint);
    color: var(--color-wine);
    font-weight: 700;
    font-size: var(--text-xs);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border: 1px solid rgba(114, 47, 69, 0.18);
}

.u-name-cell {
    display: flex;
    align-items: center;
    gap: 0.65rem;
}

.u-email-sub {
    font-size: var(--text-xs);
    color: var(--color-text-muted);
}

.u-drawer-head-title {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.u-drawer-head-icon {
    width: 38px;
    height: 38px;
    border-radius: var(--radius-md);
    background: rgba(255, 255, 255, 0.14);
    color: var(--color-gold);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    flex-shrink: 0;
}

.u-drawer-head-sub {
    margin: 0.15rem 0 0;
    font-size: var(--text-xs);
    color: rgba(255, 255, 255, 0.78);
    font-weight: 400;
}

.u-form-section {
    background: var(--color-white);
    border: 1px solid var(--color-border);
    border-radius: var(--radius-lg);
    padding: 1rem 1.1rem;
    margin-bottom: 1rem;
    box-shadow: var(--shadow-xs);
}

.u-section-title {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    font-size: var(--text-xs);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--color-wine);
    margin: 0 0 0.85rem;
}

.u-name-preview {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    padding: 0.5rem 0.75rem;
    border-radius: var(--radius-md);
    background: var(--color-light-beige);
    border: 1px dashed var(--color-border-strong);
    font-size: var(--text-xs);
    color: var(--color-text-muted);
    margin-top: 0.25rem;
}

.u-name-preview strong {
    color: var(--color-deep-wine);
    font-size: var(--text-sm);
}

.u-pw-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    margin-bottom: 0.35rem;
}

.u-pw-row .form-label {
    margin: 0;
}

.u-gen-btn {
    border: 1px solid var(--color-border);
    background: var(--color-light-beige);
    color: var(--color-deep-wine);
    font-family: inherit;
    font-size: var(--text-xs);
    font-weight: 600;
    padding: 0.25rem 0.6rem;
    border-radius: var(--radius-sm);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    transition: background-color var(--duration-fast);
}

.u-gen-btn:hover {
    background: var(--color-beige);
}

.u-pw-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.u-pw-wrap .form-control {
    padding-right: 2.75rem;
}

.u-pw-toggle {
    position: absolute;
    right: 0.375rem;
    width: 36px;
    height: 36px;
    border: none;
    background: transparent;
    color: var(--color-text-muted);
    border-radius: var(--radius-sm);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.u-pw-toggle:hover {
    color: var(--color-wine);
    background: var(--color-light-beige);
}

.u-strength {
    margin-top: 0.5rem;
}

.u-strength-bars {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 0.3rem;
    margin-bottom: 0.3rem;
}

.u-strength-bar {
    height: 4px;
    border-radius: var(--radius-pill);
    background: var(--color-border);
    transition: background-color var(--duration-fast);
}

.u-strength-bar.is-weak { background: var(--color-danger); }
.u-strength-bar.is-fair { background: var(--color-warning); }
.u-strength-bar.is-strong { background: var(--color-success); }

.u-strength-text {
    font-size: var(--text-xs);
    color: var(--color-text-muted);
}

.u-role-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0.65rem;
}

@media (max-width: 720px) {
    .u-role-grid {
        grid-template-columns: 1fr;
    }
}

.u-modal-dialog {
    max-width: 760px;
}

.u-modal-header {
    background: linear-gradient(135deg, var(--color-deep-wine), var(--color-wine));
    color: var(--color-white);
    border-bottom: none;
}

.u-modal-header h3 {
    margin: 0;
    color: var(--color-white);
    font-size: 1.05rem;
}

.u-modal-body {
    background: var(--color-warm-cream);
}

.u-role-card {
    position: relative;
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 0.75rem 0.875rem;
    border: 1.5px solid var(--color-border);
    border-radius: var(--radius-md);
    background: var(--color-warm-cream);
    cursor: pointer;
    transition: border-color var(--duration-fast), background-color var(--duration-fast), box-shadow var(--duration-fast);
}

.u-role-card:hover {
    border-color: var(--color-light-wine);
    background: var(--color-white);
}

.u-role-card input[type="radio"] {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.u-role-card.is-selected {
    border-color: var(--color-wine);
    background: var(--color-white);
    box-shadow: 0 0 0 3px var(--color-wine-ring);
}

.u-role-icon {
    width: 34px;
    height: 34px;
    border-radius: var(--radius-sm);
    background: var(--color-light-beige);
    color: var(--color-wine);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    margin-top: 0.1rem;
}

.u-role-card.is-selected .u-role-icon {
    background: var(--color-wine);
    color: var(--color-white);
}

.u-role-info strong {
    display: block;
    font-size: var(--text-sm);
    color: var(--color-deep-wine);
}

.u-role-info span {
    display: block;
    font-size: var(--text-xs);
    color: var(--color-text-muted);
    line-height: 1.35;
}

.u-role-check {
    margin-left: auto;
    color: var(--color-wine);
    opacity: 0;
    transition: opacity var(--duration-fast);
}

.u-role-card.is-selected .u-role-check {
    opacity: 1;
}

.u-drawer-error {
    display: none;
    align-items: flex-start;
    gap: 0.5rem;
    padding: 0.7rem 0.875rem;
    border-radius: var(--radius-md);
    background: var(--color-danger-soft);
    color: var(--color-danger);
    border: 1px solid rgba(184, 58, 75, 0.25);
    font-size: var(--text-sm);
    margin-bottom: 1rem;
}

.u-drawer-error.is-visible {
    display: flex;
}

.u-drawer-actions {
    display: flex;
    gap: 0.65rem;
    justify-content: flex-end;
    padding-top: 0.5rem;
}

.u-pw-suggestions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    margin-top: 0.6rem;
}

.u-pw-chip {
    border: 1px dashed var(--color-border-strong);
    background: var(--color-light-beige);
    color: var(--color-deep-wine);
    font-family: var(--font-mono);
    font-size: var(--text-xs);
    font-weight: 600;
    padding: 0.25rem 0.55rem;
    border-radius: var(--radius-sm);
    cursor: pointer;
    transition: all var(--duration-fast);
}

.u-pw-chip:hover {
    border-color: var(--color-wine);
    background: var(--color-wine-tint);
    color: var(--color-wine);
}
</style>

<section class="ems-card">
    <div class="ems-card-header">
        <div>
            <h2 class="ems-card-title">All Users &amp; RBAC Roles</h2>
        </div>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
            <div id="studentExportActions" style="display:none;gap:0.5rem;">
                <button type="button" id="btnExportCsv" class="btn btn-secondary btn-sm">
                    <i class="fas fa-file-csv" aria-hidden="true"></i> Export CSV
                </button>
                <button type="button" id="btnExportExcel" class="btn btn-secondary btn-sm">
                    <i class="fas fa-file-excel" aria-hidden="true"></i> Export Excel
                </button>
            </div>
            <button type="button" id="btnAddUser" class="btn btn-primary btn-sm">
                <i class="fas fa-user-plus" aria-hidden="true"></i> Create User
            </button>
        </div>
    </div>

    <div class="u-filter-bar">
        <div class="u-role-tabs" id="roleFilterTabs" role="tablist" aria-label="Filter users by role">
            <button type="button" class="u-role-tab is-active" data-role="all" role="tab" aria-selected="true">
                <span>All Users</span>
                <span class="u-role-tab-count" id="countAll">0</span>
            </button>
            <button type="button" class="u-role-tab" data-role="admin" role="tab" aria-selected="false">
                <i class="fas fa-crown" aria-hidden="true"></i>
                <span>Administrators</span>
                <span class="u-role-tab-count" id="countAdmin">0</span>
            </button>
            <button type="button" class="u-role-tab" data-role="employee" role="tab" aria-selected="false">
                <i class="fas fa-chalkboard-user" aria-hidden="true"></i>
                <span>Employees</span>
                <span class="u-role-tab-count" id="countEmployee">0</span>
            </button>
            <button type="button" class="u-role-tab" data-role="student" role="tab" aria-selected="false">
                <i class="fas fa-graduation-cap" aria-hidden="true"></i>
                <span>Students</span>
                <span class="u-role-tab-count" id="countStudent">0</span>
            </button>
        </div>

        <div class="u-search-wrap">
            <input type="search" id="userSearchInput" class="form-control" placeholder="Search User ID, name, or email...">
            <button type="button" id="btnUserSearch" class="btn btn-secondary btn-sm">
                <i class="fas fa-search" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <div class="ems-table-wrap">
        <table class="ems-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User ID</th>
                    <th>Name</th>
                    <th>Role</th>
                    <th>LMC Status</th>
                    <th>Created By</th>
                    <th>Last Updated By</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="usersBody">
                <tr><td colspan="9">Loading users...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<div id="userModal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="userModalTitle">
    <div class="modal u-modal-dialog">
        <div class="modal-header u-modal-header">
            <div class="u-drawer-head-title">
                <span class="u-drawer-head-icon"><i class="fas fa-user-shield" aria-hidden="true"></i></span>
                <div>
                    <h3 id="userModalTitle">Create User Account</h3>
                    <p class="u-drawer-head-sub">Select a role and enter the corresponding account details</p>
                </div>
            </div>
            <button type="button" id="btnCloseUserModal" class="ems-drawer-close" aria-label="Close pop-up">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
        </div>

        <div class="modal-body u-modal-body">
            <div id="createUserError" class="u-drawer-error" role="alert">
                <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
                <span id="createUserErrorText"></span>
            </div>

            <form id="createUserForm" novalidate>
                <div class="u-form-section">
                    <h4 class="u-section-title">
                        <i class="fas fa-shield-halved" aria-hidden="true"></i> 1. Select Account Role *
                    </h4>
                    <div class="u-role-grid" id="uRoleGrid">
                        <label class="u-role-card" data-role="admin">
                            <input type="radio" name="uRoleRadio" value="admin">
                            <span class="u-role-icon"><i class="fas fa-crown" aria-hidden="true"></i></span>
                            <div class="u-role-info">
                                <strong>Administrator</strong>
                                <span>Full EMS &amp; governance access</span>
                            </div>
                            <i class="fas fa-circle-check u-role-check" aria-hidden="true"></i>
                        </label>
                        <label class="u-role-card" data-role="employee">
                            <input type="radio" name="uRoleRadio" value="employee">
                            <span class="u-role-icon"><i class="fas fa-chalkboard-user" aria-hidden="true"></i></span>
                            <div class="u-role-info">
                                <strong>Employee</strong>
                                <span>Faculty, counsellor &amp; staff</span>
                            </div>
                            <i class="fas fa-circle-check u-role-check" aria-hidden="true"></i>
                        </label>
                        <label class="u-role-card is-selected" data-role="student">
                            <input type="radio" name="uRoleRadio" value="student" checked>
                            <span class="u-role-icon"><i class="fas fa-graduation-cap" aria-hidden="true"></i></span>
                            <div class="u-role-info">
                                <strong>Student</strong>
                                <span>Portal &amp; SETYYMMSN ID</span>
                            </div>
                            <i class="fas fa-circle-check u-role-check" aria-hidden="true"></i>
                        </label>
                    </div>
                    <input type="hidden" id="uRole" value="student">
                </div>

                <div class="u-form-section" id="uStudentSection" style="display:none;">
                    <h4 class="u-section-title">
                        <i class="fas fa-user-graduate" aria-hidden="true"></i> 2. Student Admission Details
                    </h4>
                    <div class="ems-form-grid cols-2">
                        <div class="form-group" style="margin-bottom:0.5rem;">
                            <label class="form-label" for="uJoiningDate">Joining Date *</label>
                            <input type="date" id="uJoiningDate" class="form-control">
                        </div>
                        <div class="form-group" style="margin-bottom:0.5rem;">
                            <label class="form-label" for="uCourse">Course</label>
                            <select id="uCourse" class="form-select">
                                <option value="">Select course</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:0.5rem;">
                            <label class="form-label" for="uBatchTiming">Batch Timing</label>
                            <select id="uBatchTiming" class="form-select">
                                <option value="">Select batch</option>
                                <option value="09-11">09-11</option>
                                <option value="10-12">10-12</option>
                                <option value="11-01">11-01</option>
                                <option value="03-05">03-05</option>
                                <option value="04-06">04-06</option>
                                <option value="05-07">05-07</option>
                                <option value="06-08">06-08</option>
                                <option value="07-09">07-09</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:0.5rem;">
                            <label class="form-label" for="uFatherName">Father's Name</label>
                            <input type="text" id="uFatherName" class="form-control" placeholder="Optional">
                        </div>
                        <div class="form-group" style="margin-bottom:0.5rem;">
                            <label class="form-label" for="uGender">Gender</label>
                            <select id="uGender" class="form-select">
                                <option value="">Select</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:0.5rem;">
                            <label class="form-label" for="uDob">Date of Birth</label>
                            <input type="date" id="uDob" class="form-control">
                        </div>
                        <div class="form-group" style="margin-bottom:0.5rem;">
                            <label class="form-label" for="uState">State</label>
                            <input type="text" id="uState" class="form-control" placeholder="e.g. Delhi">
                        </div>
                        <div class="form-group" style="margin-bottom:0.5rem;">
                            <label class="form-label" for="uPincode">Pincode</label>
                            <input type="text" id="uPincode" class="form-control" maxlength="20" placeholder="e.g. 110001">
                        </div>
                        <div class="form-group" style="margin-bottom:0.5rem;grid-column:1 / -1;">
                            <label class="form-label" for="uAddress">Address</label>
                            <input type="text" id="uAddress" class="form-control" placeholder="Full residential address">
                        </div>
                        <div class="form-group" style="margin-bottom:0.5rem;">
                            <label class="form-label" for="uLmcStartDate">LMC Start Date</label>
                            <input type="date" id="uLmcStartDate" class="form-control">
                        </div>
                        <div class="form-group" style="margin-bottom:0.5rem;">
                            <label class="form-label" for="uLmcEndDate">LMC End Date (90 days)</label>
                            <input type="date" id="uLmcEndDate" class="form-control">
                        </div>
                        <div class="form-group" style="margin-bottom:0.5rem;">
                            <label class="form-label" for="uPhoto">Photo (Max 10 MB)</label>
                            <input type="file" id="uPhoto" class="form-control" accept="image/jpeg,image/png,image/webp">
                            <span class="u-field-hint">JPG, PNG or WEBP up to 10 MB</span>
                        </div>
                        <div class="form-group" style="margin-bottom:0.5rem;">
                            <label class="form-label" for="uLmcValidation">LMC Status</label>
                            <select id="uLmcValidation" class="form-select">
                                <option value="Pending">Pending</option>
                                <option value="Active" selected>Active</option>
                                <option value="InActive">InActive</option>
                            </select>
                        </div>
                    </div>
                    <div class="u-name-preview" id="uStudentIdFormulaBox">
                        <span>Generated Student ID (SETYYMMSN)</span>
                        <strong id="uStudentIdPreview">—</strong>
                    </div>
                </div>

                <div class="u-form-section">
                    <h4 class="u-section-title">
                        <i class="fas fa-id-badge" aria-hidden="true"></i> Identity &amp; Contact
                    </h4>
                    <div class="ems-form-grid cols-2">
                        <div class="form-group" style="margin-bottom:0.5rem;">
                            <label class="form-label" for="uFirstName">First Name *</label>
                            <input type="text" id="uFirstName" class="form-control" minlength="2" required placeholder="e.g. Aarav" autocomplete="given-name">
                        </div>
                        <div class="form-group" style="margin-bottom:0.5rem;">
                            <label class="form-label" for="uLastName">Last Name</label>
                            <input type="text" id="uLastName" class="form-control" placeholder="e.g. Sharma" autocomplete="family-name">
                        </div>
                        <div class="form-group" style="margin-bottom:0.5rem;">
                            <label class="form-label" for="uCard">User ID (Login ID)</label>
                            <input type="text" id="uCard" class="form-control" placeholder="Auto-generated if blank">
                            <small id="uCardHint" style="display:none;color:var(--color-text-muted);font-size:0.72rem;"></small>
                        </div>
                        <div class="form-group" style="margin-bottom:0.5rem;">
                            <label class="form-label" for="uPhone" id="uPhoneLabel">Phone</label>
                            <input type="text" id="uPhone" class="form-control" placeholder="e.g. 9876543210">
                        </div>
                        <div class="form-group" style="margin-bottom:0.5rem;">
                            <label class="form-label" for="uEmail">Email</label>
                            <input type="email" id="uEmail" class="form-control" placeholder="Optional">
                        </div>
                    </div>
                    <div class="u-name-preview">
                        <span>Display Name</span>
                        <strong id="uNamePreview">—</strong>
                    </div>
                </div>

                <div class="u-form-section">
                    <h4 class="u-section-title">
                        <i class="fas fa-key" aria-hidden="true"></i> Security &amp; Password
                    </h4>
                    <div class="form-group" style="margin-bottom:0;">
                        <div class="u-pw-row">
                            <label class="form-label" for="uPass">Password *</label>
                            <button type="button" id="uGenPassBtn" class="u-gen-btn">
                                <i class="fas fa-wand-magic-sparkles" aria-hidden="true"></i> Generate Strong
                            </button>
                        </div>
                        <div class="u-pw-wrap">
                            <input type="password" id="uPass" class="form-control" minlength="6" required placeholder="Minimum 6 characters" autocomplete="new-password">
                            <button type="button" id="uTogglePassBtn" class="u-pw-toggle" aria-label="Show password" aria-pressed="false">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="u-strength" aria-live="polite">
                            <div class="u-strength-bars" id="uStrengthBars">
                                <span class="u-strength-bar"></span>
                                <span class="u-strength-bar"></span>
                                <span class="u-strength-bar"></span>
                                <span class="u-strength-bar"></span>
                            </div>
                            <span class="u-strength-text" id="uStrengthText">Minimum 6 characters required</span>
                        </div>
                    </div>
                </div>

                <div class="u-drawer-actions">
                    <button type="button" id="btnCancelUserModal" class="btn btn-secondary">Cancel</button>
                    <button type="submit" id="uSubmitBtn" class="btn btn-primary">
                        <i class="fas fa-user-plus" aria-hidden="true"></i> Create User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Student View / Edit Pop-up Modal (for Student rows) -->
<div id="studentDrawer" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="studentDrawerTitle">
    <div class="modal u-modal-dialog">
        <div class="modal-header u-modal-header">
            <h3 id="studentDrawerTitle">Student Details</h3>
            <button type="button" id="btnCloseStudentModal" class="ems-drawer-close" aria-label="Close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body u-modal-body">
            <form id="studentForm">
                <input type="hidden" id="sId" value="0">
                <div class="ems-form-grid cols-2">
                    <div class="form-group">
                        <label class="form-label" for="sUCard">User ID</label>
                        <input type="text" id="sUCard" class="form-control" readonly style="background:var(--color-light-beige);cursor:not-allowed;">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sFName">First Name *</label>
                        <input type="text" id="sFName" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sLName">Last Name</label>
                        <input type="text" id="sLName" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sFather">Father's Name</label>
                        <input type="text" id="sFather" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sPhone">Phone *</label>
                        <input type="text" id="sPhone" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sEmail">Email</label>
                        <input type="email" id="sEmail" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sDob">Date of Birth</label>
                        <input type="date" id="sDob" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sGender">Gender</label>
                        <select id="sGender" class="form-select">
                            <option value="">Select</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sCourse">Course</label>
                        <select id="sCourse" class="form-select">
                            <option value="">Select course</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sJoiningDate">Joining Date</label>
                        <input type="date" id="sJoiningDate" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sBatchTiming">Batch Timing</label>
                        <select id="sBatchTiming" class="form-select">
                            <option value="">Select batch</option>
                            <option value="09-11">09-11</option>
                            <option value="10-12">10-12</option>
                            <option value="11-01">11-01</option>
                            <option value="03-05">03-05</option>
                            <option value="04-06">04-06</option>
                            <option value="05-07">05-07</option>
                            <option value="06-08">06-08</option>
                            <option value="07-09">07-09</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sLmcValidation">LMC Status</label>
                        <select id="sLmcValidation" class="form-select">
                            <option value="Pending">Pending</option>
                            <option value="Active">Active</option>
                            <option value="InActive">InActive</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sLmcStartDate">LMC Start Date</label>
                        <input type="date" id="sLmcStartDate" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sLmcEndDate">LMC End Date</label>
                        <input type="date" id="sLmcEndDate" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sState">State</label>
                        <input type="text" id="sState" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sPincode">Pincode</label>
                        <input type="text" id="sPincode" class="form-control" maxlength="20" placeholder="e.g. 110001">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sPhoto">Photo (Max 10 MB)</label>
                        <input type="file" id="sPhoto" class="form-control" accept="image/jpeg,image/png,image/webp">
                        <span id="sPhotoCurrent" class="u-field-hint">JPG, PNG or WEBP up to 10 MB</span>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="sVillage">Address</label>
                    <input type="text" id="sVillage" class="form-control">
                </div>
                <div style="display:flex;gap:0.5rem;justify-content:flex-end;">
                    <button type="button" id="btnCancelStudentModal" class="btn btn-secondary">Cancel</button>
                    <button type="submit" id="btnSaveStudentModal" class="btn btn-primary"><i class="fas fa-save"></i> Save Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Interactive Reset Password Pop-up Modal -->
<div id="resetPassModal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="resetPassTitle">
    <div class="modal u-modal-dialog" style="max-width:520px;">
        <div class="modal-header u-modal-header">
            <div class="u-drawer-head-title">
                <span class="u-drawer-head-icon"><i class="fas fa-key" aria-hidden="true"></i></span>
                <div>
                    <h3 id="resetPassTitle">Reset Password</h3>
                    <p class="u-drawer-head-sub" id="resetPassSub">Choose or generate a strong password</p>
                </div>
            </div>
            <button type="button" id="btnCloseResetPassModal" class="ems-drawer-close" aria-label="Close pop-up">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
        </div>
        <div class="modal-body u-modal-body">
            <div id="resetPassError" class="u-drawer-error" role="alert">
                <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
                <span id="resetPassErrorText"></span>
            </div>
            <form id="resetPassForm" novalidate>
                <input type="hidden" id="rpUserId" value="0">
                <div class="u-form-section">
                    <div class="u-pw-row">
                        <label class="form-label" for="rpPass">New Password *</label>
                        <div style="display:flex;gap:0.35rem;">
                            <button type="button" id="rpGenBtn" class="u-gen-btn">
                                <i class="fas fa-wand-magic-sparkles" aria-hidden="true"></i> Generate Strong
                            </button>
                            <button type="button" id="rpCopyBtn" class="u-gen-btn" title="Copy password">
                                <i class="fas fa-copy" aria-hidden="true"></i> Copy
                            </button>
                        </div>
                    </div>
                    <div class="u-pw-wrap">
                        <input type="password" id="rpPass" class="form-control" minlength="6" placeholder="Minimum 6 characters" required>
                        <button type="button" id="rpToggleBtn" class="u-pw-toggle" aria-label="Show password" aria-pressed="false">
                            <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="u-strength">
                        <div class="u-strength-bars" id="rpStrengthBars" aria-hidden="true">
                            <span class="u-strength-bar"></span>
                            <span class="u-strength-bar"></span>
                            <span class="u-strength-bar"></span>
                            <span class="u-strength-bar"></span>
                        </div>
                        <span class="u-strength-text" id="rpStrengthText">Minimum 6 characters required</span>
                    </div>
                    <div style="margin-top:0.85rem;">
                        <div style="display:flex;align-items:center;justify-content:space-between;">
                            <span style="font-size:var(--text-xs);font-weight:600;color:var(--color-text-muted);">Strong Password Suggestions (click to use):</span>
                            <button type="button" id="rpRefreshSuggestions" class="u-gen-btn" style="padding:0.15rem 0.45rem;" title="New suggestions">
                                <i class="fas fa-rotate" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="u-pw-suggestions" id="rpSuggestions"></div>
                    </div>
                </div>
                <div class="u-drawer-actions">
                    <button type="button" id="btnCancelResetPassModal" class="btn btn-secondary">Cancel</button>
                    <button type="submit" id="rpSubmitBtn" class="btn btn-primary">
                        <i class="fas fa-check" aria-hidden="true"></i> Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const API = '<?= Response::e(BASE_URL . '/api/admin/users.php') ?>';
    const STUDENT_API = '<?= Response::e(BASE_URL . '/api/admin/students.php') ?>';
    const COURSE_API = '<?= Response::e(BASE_URL . '/api/admin/courses.php') ?>';
    const myId = <?= (int) (Auth::id() ?? 0) ?>;

    let activeRoleFilter = 'all';
    let lastAutoStudentId = '';
    let usersById = {};

    const firstNameEl = document.getElementById('uFirstName');
    const lastNameEl = document.getElementById('uLastName');
    const uCardEl = document.getElementById('uCard');
    const uCardHintEl = document.getElementById('uCardHint');
    const uEmailEl = document.getElementById('uEmail');
    const uStudentSection = document.getElementById('uStudentSection');
    const uJoiningDateEl = document.getElementById('uJoiningDate');
    const uPhoneEl = document.getElementById('uPhone');
    const uPhoneLabel = document.getElementById('uPhoneLabel');
    const uCourseEl = document.getElementById('uCourse');
    const uBatchTimingEl = document.getElementById('uBatchTiming');
    const uFatherNameEl = document.getElementById('uFatherName');
    const uGenderEl = document.getElementById('uGender');
    const uDobEl = document.getElementById('uDob');
    const uStateEl = document.getElementById('uState');
    const uPincodeEl = document.getElementById('uPincode');
    const uAddressEl = document.getElementById('uAddress');
    const uLmcStartDateEl = document.getElementById('uLmcStartDate');
    const uLmcEndDateEl = document.getElementById('uLmcEndDate');
    const uLmcValidationEl = document.getElementById('uLmcValidation');
    const uPhotoEl = document.getElementById('uPhoto');
    const userModalEl = document.getElementById('userModal');
    const studentDrawerEl = document.getElementById('studentDrawer');
    const uStudentIdPreview = document.getElementById('uStudentIdPreview');
    const studentExportActions = document.getElementById('studentExportActions');
    const namePreviewEl = document.getElementById('uNamePreview');
    const passEl = document.getElementById('uPass');
    const togglePassBtn = document.getElementById('uTogglePassBtn');
    const genPassBtn = document.getElementById('uGenPassBtn');
    const strengthBars = document.querySelectorAll('#uStrengthBars .u-strength-bar');
    const strengthText = document.getElementById('uStrengthText');
    const roleInput = document.getElementById('uRole');
    const roleCards = document.querySelectorAll('#uRoleGrid .u-role-card');
    const errorBox = document.getElementById('createUserError');
    const errorText = document.getElementById('createUserErrorText');
    const submitBtn = document.getElementById('uSubmitBtn');
    const searchInput = document.getElementById('userSearchInput');
    const roleTabs = document.querySelectorAll('#roleFilterTabs .u-role-tab');

    function getInitials(name) {
        const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
        if (!parts.length) return '?';
        if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    }

    function roleBadge(role) {
        if (role === 'admin') return '<span class="badge-pill badge-wine">Administrator</span>';
        if (role === 'employee') return '<span class="badge-pill badge-gold">Employee</span>';
        return '<span class="badge-pill badge-success">Student</span>';
    }

    function lmcBadge(u) {
        if (u.role !== 'student') return '—';
        const status = String(u.lmc_validation || '').trim() || 'Pending';
        const lower = status.toLowerCase();
        let cls = 'badge-wine';
        if (lower === 'active' || lower === 'approved') cls = 'badge-success';
        else if (lower === 'pending') cls = 'badge-gold';
        else if (lower === 'inactive' || lower === 'rejected') cls = 'badge-danger';
        const exp = u.lmc_end_date ? `<div class="u-email-sub" style="white-space:nowrap;">Exp: ${AdminEMS.esc(u.lmc_end_date)}</div>` : '';
        return `<span class="badge-pill ${cls}">${AdminEMS.esc(status)}</span>${exp}`;
    }

    function updateNamePreview() {
        const full = `${firstNameEl.value.trim()} ${lastNameEl.value.trim()}`.trim();
        namePreviewEl.textContent = full || '—';
    }

    function updatePasswordStrength(pw) {
        let score = 0;
        if (pw.length >= 6) score++;
        if (pw.length >= 10) score++;
        if (/[A-Z]/.test(pw) && /[a-z]/.test(pw)) score++;
        if (/[0-9!@#$%^&*]/.test(pw)) score++;

        const cls = score <= 1 ? 'is-weak' : (score <= 2 ? 'is-fair' : 'is-strong');
        strengthBars.forEach((bar, idx) => {
            bar.className = 'u-strength-bar' + (pw.length > 0 && idx < score ? ` ${cls}` : '');
        });

        if (!pw.length) {
            strengthText.textContent = 'Minimum 6 characters required';
        } else if (pw.length < 6) {
            strengthText.textContent = `Too short (${pw.length}/6 characters minimum)`;
        } else if (score <= 2) {
            strengthText.textContent = 'Fair password — add numbers or uppercase for better security';
        } else {
            strengthText.textContent = 'Strong password';
        }
    }

    function todayIso() {
        const d = new Date();
        const yyyy = d.getFullYear();
        const mm = String(d.getMonth() + 1).padStart(2, '0');
        const dd = String(d.getDate()).padStart(2, '0');
        return `${yyyy}-${mm}-${dd}`;
    }

    function addDaysIso(isoDate, days) {
        const parts = String(isoDate || '').split('-').map(Number);
        const d = (parts.length === 3 && parts[0] && parts[1] && parts[2])
            ? new Date(parts[0], parts[1] - 1, parts[2])
            : new Date();
        d.setDate(d.getDate() + days);
        const yyyy = d.getFullYear();
        const mm = String(d.getMonth() + 1).padStart(2, '0');
        const dd = String(d.getDate()).padStart(2, '0');
        return `${yyyy}-${mm}-${dd}`;
    }

    async function refreshStudentIdPreview(forceUpdate = false) {
        if (roleInput.value !== 'student') return;
        uStudentIdPreview.textContent = 'Calculating...';
        try {
            const res = await AdminEMS.api(`${API}?action=next_student_id`);
            const data = res.data || {};
            const generated = data.user_id || '';
            const cnt = Number(data.cnt ?? 0);
            const sn = data.sn || '';
            uStudentIdPreview.textContent = generated
                ? `${generated} (cnt: ${cnt} → sn: ${sn})`
                : '—';

            const currentVal = uCardEl.value.trim();
            if (forceUpdate || currentVal === '' || currentVal === lastAutoStudentId) {
                uCardEl.value = generated;
            }
            lastAutoStudentId = generated;
            uCardHintEl.textContent = `SET + YY(${data.yy || ''}) + MM(${data.mm || ''}) + SN(${sn}) based on current date`;
            uCardHintEl.style.display = 'block';
        } catch (err) {
            uStudentIdPreview.textContent = 'Error calculating ID';
        }
    }

    function setSelectedRole(role) {
        roleInput.value = role;
        roleCards.forEach((card) => {
            const match = card.getAttribute('data-role') === role;
            card.classList.toggle('is-selected', match);
            const radio = card.querySelector('input[type="radio"]');
            if (radio) radio.checked = match;
        });

        const isStudent = role === 'student';
        uStudentSection.style.display = isStudent ? 'block' : 'none';
        uPhoneLabel.textContent = isStudent ? 'Phone *' : 'Phone';
        if (isStudent) {
            if (!uJoiningDateEl.value) {
                uJoiningDateEl.value = todayIso();
            }
            refreshStudentIdPreview(true);
        } else {
            uCardHintEl.style.display = 'none';
            if (uCardEl.value.trim() === lastAutoStudentId) {
                uCardEl.value = '';
            }
            lastAutoStudentId = '';
        }
    }

    function openUserModal() {
        userModalEl.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    function closeUserModal() {
        userModalEl.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    function showFormError(msg) {
        if (!msg) {
            errorBox.classList.remove('is-visible');
            errorText.textContent = '';
            return;
        }
        errorText.textContent = msg;
        errorBox.classList.add('is-visible');
    }

    function openCreateDrawer(defaultRole = 'student') {
        document.getElementById('createUserForm').reset();
        lastAutoStudentId = '';
        uJoiningDateEl.value = todayIso();
        uLmcValidationEl.value = 'Active';
        uLmcStartDateEl.value = todayIso();
        uLmcEndDateEl.value = addDaysIso(uLmcStartDateEl.value, 90);
        passEl.type = 'password';
        togglePassBtn.setAttribute('aria-pressed', 'false');
        togglePassBtn.setAttribute('aria-label', 'Show password');
        togglePassBtn.querySelector('i').className = 'fas fa-eye';
        setSelectedRole(['admin', 'employee', 'student'].includes(defaultRole) ? defaultRole : 'student');
        updateNamePreview();
        updatePasswordStrength('');
        showFormError('');
        openUserModal();
        setTimeout(() => firstNameEl.focus(), 180);
    }

    document.getElementById('btnCloseUserModal').addEventListener('click', closeUserModal);
    document.getElementById('btnCancelUserModal').addEventListener('click', closeUserModal);
    userModalEl.addEventListener('click', (e) => {
        if (e.target === userModalEl) closeUserModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && userModalEl.classList.contains('is-open')) {
            closeUserModal();
        }
    });

    firstNameEl.addEventListener('input', updateNamePreview);
    lastNameEl.addEventListener('input', updateNamePreview);
    passEl.addEventListener('input', () => updatePasswordStrength(passEl.value));
    uLmcStartDateEl.addEventListener('change', () => {
        if (uLmcStartDateEl.value) {
            uLmcEndDateEl.value = addDaysIso(uLmcStartDateEl.value, 90);
        }
    });

    togglePassBtn.addEventListener('click', () => {
        const show = passEl.type === 'password';
        passEl.type = show ? 'text' : 'password';
        togglePassBtn.setAttribute('aria-pressed', String(show));
        togglePassBtn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        togglePassBtn.querySelector('i').className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
    });

    genPassBtn.addEventListener('click', () => {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$';
        let generated = '';
        for (let i = 0; i < 10; i++) {
            generated += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        passEl.value = generated;
        passEl.type = 'text';
        togglePassBtn.setAttribute('aria-pressed', 'true');
        togglePassBtn.setAttribute('aria-label', 'Hide password');
        togglePassBtn.querySelector('i').className = 'fas fa-eye-slash';
        updatePasswordStrength(generated);
    });

    roleCards.forEach((card) => {
        card.addEventListener('click', () => setSelectedRole(card.getAttribute('data-role')));
    });

    function applyRoleTabUI(role) {
        activeRoleFilter = role;
        roleTabs.forEach((t) => {
            const active = (t.getAttribute('data-role') || 'all') === role;
            t.classList.toggle('is-active', active);
            t.setAttribute('aria-selected', String(active));
        });
        studentExportActions.style.display = role === 'student' ? 'inline-flex' : 'none';
    }

    roleTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            applyRoleTabUI(tab.getAttribute('data-role') || 'all');
            loadUsers();
        });
    });

    document.getElementById('btnUserSearch').addEventListener('click', loadUsers);
    searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            loadUsers();
        }
    });

    async function loadUsers() {
        try {
            const params = new URLSearchParams();
            if (activeRoleFilter !== 'all') params.set('role', activeRoleFilter);
            const q = searchInput.value.trim();
            if (q) params.set('q', q);

            const res = await AdminEMS.api(`${API}?${params.toString()}`);
            const users = res.data.users || [];
            usersById = {};
            users.forEach(u => { usersById[Number(u.id)] = u; });
            const counts = res.data.counts || {};

            document.getElementById('countAll').textContent = counts.all ?? users.length;
            document.getElementById('countAdmin').textContent = counts.admin ?? 0;
            document.getElementById('countEmployee').textContent = counts.employee ?? 0;
            document.getElementById('countStudent').textContent = counts.student ?? 0;

            if (!users.length) {
                document.getElementById('usersBody').innerHTML = '<tr><td colspan="9">No matching users found.</td></tr>';
                return;
            }

            document.getElementById('usersBody').innerHTML = users.map(u => {
                const createdBy = u.created_by_name ? AdminEMS.esc(u.created_by_name) : (u.created_by ? `#${u.created_by}` : '—');
                const updatedBy = u.updated_by_name ? AdminEMS.esc(u.updated_by_name) : (u.updated_by ? `#${u.updated_by}` : '—');
                const displayName = u.username || u.user_id || `User #${u.id}`;

                return `
                    <tr>
                        <td>#${u.id}</td>
                        <td><span class="u-uid-code">${AdminEMS.esc(u.user_id || '—')}</span></td>
                        <td>
                            <div class="u-name-cell">
                                <span class="u-avatar" aria-hidden="true">${AdminEMS.esc(getInitials(displayName))}</span>
                                <div>
                                    <strong>${AdminEMS.esc(displayName)}</strong>
                                    ${Number(u.id) === myId ? '<span class="badge-pill badge-gold" style="margin-left:0.35rem;">You</span>' : ''}
                                    ${u.email ? `<div class="u-email-sub">${AdminEMS.esc(u.email)}</div>` : ''}
                                </div>
                            </div>
                        </td>
                        <td>${roleBadge(u.role)}</td>
                        <td>${lmcBadge(u)}</td>
                        <td>${createdBy}</td>
                        <td>${updatedBy}</td>
                        <td style="white-space:nowrap;">${AdminEMS.esc((u.created_at || '').slice(0, 10))}</td>
                        <td style="white-space:nowrap;">
                            ${u.role === 'student' ? `<button type="button" class="btn btn-secondary btn-sm" onclick="viewStudent(${u.id})"><i class="fas fa-eye"></i> View</button> <button type="button" class="btn btn-secondary btn-sm" onclick="editStudent(${u.id})"><i class="fas fa-pen"></i> Edit</button>` : ''}
                            <button type="button" class="btn btn-secondary btn-sm" onclick="resetPass(${u.id})">Reset PW</button>
                            <button type="button" class="btn btn-danger btn-sm" ${Number(u.id) === myId ? 'disabled' : ''} onclick="deleteUser(${u.id})"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                `;
            }).join('');
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    }

    window.updateRole = async (userId, role) => {
        try {
            await AdminEMS.api(API, { method: 'POST', body: { action: 'update_role', user_id: userId, role } });
            AdminEMS.toast('Role updated', 'success');
            loadUsers();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
            loadUsers();
        }
    };

    const resetPassModalEl = document.getElementById('resetPassModal');
    const rpUserIdEl = document.getElementById('rpUserId');
    const rpSubEl = document.getElementById('resetPassSub');
    const rpPassEl = document.getElementById('rpPass');
    const rpToggleBtn = document.getElementById('rpToggleBtn');
    const rpGenBtn = document.getElementById('rpGenBtn');
    const rpCopyBtn = document.getElementById('rpCopyBtn');
    const rpSuggestionsEl = document.getElementById('rpSuggestions');
    const rpStrengthBars = document.querySelectorAll('#rpStrengthBars .u-strength-bar');
    const rpStrengthText = document.getElementById('rpStrengthText');
    const rpErrorBox = document.getElementById('resetPassError');
    const rpErrorText = document.getElementById('resetPassErrorText');
    const rpSubmitBtn = document.getElementById('rpSubmitBtn');

    function generateStrongPassword(len = 12) {
        const upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        const lower = 'abcdefghijkmnopqrstuvwxyz';
        const nums = '23456789';
        const syms = '!@#$%&*';
        const all = upper + lower + nums + syms;
        const pick = (str) => str.charAt(Math.floor(Math.random() * str.length));
        const chars = [pick(upper), pick(lower), pick(nums), pick(syms)];
        for (let i = chars.length; i < len; i++) {
            chars.push(pick(all));
        }
        for (let i = chars.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [chars[i], chars[j]] = [chars[j], chars[i]];
        }
        return chars.join('');
    }

    function updateResetStrength(pw) {
        let score = 0;
        if (pw.length >= 6) score++;
        if (pw.length >= 10) score++;
        if (/[A-Z]/.test(pw) && /[a-z]/.test(pw)) score++;
        if (/[0-9!@#$%^&*]/.test(pw)) score++;

        const cls = score <= 1 ? 'is-weak' : (score <= 2 ? 'is-fair' : 'is-strong');
        rpStrengthBars.forEach((bar, idx) => {
            bar.className = 'u-strength-bar' + (pw.length > 0 && idx < score ? ` ${cls}` : '');
        });

        if (!pw.length) {
            rpStrengthText.textContent = 'Minimum 6 characters required';
        } else if (pw.length < 6) {
            rpStrengthText.textContent = `Too short (${pw.length}/6 characters minimum)`;
        } else if (score <= 2) {
            rpStrengthText.textContent = 'Fair password — add numbers, uppercase, or symbols';
        } else {
            rpStrengthText.textContent = 'Strong password';
        }
    }

    function renderResetSuggestions() {
        const list = [generateStrongPassword(10), generateStrongPassword(12), generateStrongPassword(12)];
        rpSuggestionsEl.innerHTML = list.map(pw =>
            `<button type="button" class="u-pw-chip" data-pw="${AdminEMS.esc(pw)}">${AdminEMS.esc(pw)}</button>`
        ).join('');
        rpSuggestionsEl.querySelectorAll('.u-pw-chip').forEach(btn => {
            btn.addEventListener('click', () => {
                const pw = btn.getAttribute('data-pw') || '';
                rpPassEl.value = pw;
                rpPassEl.type = 'text';
                rpToggleBtn.setAttribute('aria-pressed', 'true');
                rpToggleBtn.setAttribute('aria-label', 'Hide password');
                rpToggleBtn.querySelector('i').className = 'fas fa-eye-slash';
                updateResetStrength(pw);
                rpErrorBox.classList.remove('is-visible');
            });
        });
    }

    function closeResetPassModal() {
        resetPassModalEl.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    document.getElementById('btnCloseResetPassModal').addEventListener('click', closeResetPassModal);
    document.getElementById('btnCancelResetPassModal').addEventListener('click', closeResetPassModal);
    resetPassModalEl.addEventListener('click', (e) => {
        if (e.target === resetPassModalEl) closeResetPassModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && resetPassModalEl.classList.contains('is-open')) {
            closeResetPassModal();
        }
    });

    rpPassEl.addEventListener('input', () => updateResetStrength(rpPassEl.value));
    rpToggleBtn.addEventListener('click', () => {
        const show = rpPassEl.type === 'password';
        rpPassEl.type = show ? 'text' : 'password';
        rpToggleBtn.setAttribute('aria-pressed', String(show));
        rpToggleBtn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        rpToggleBtn.querySelector('i').className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
    });
    rpGenBtn.addEventListener('click', () => {
        const pw = generateStrongPassword(12);
        rpPassEl.value = pw;
        rpPassEl.type = 'text';
        rpToggleBtn.setAttribute('aria-pressed', 'true');
        rpToggleBtn.setAttribute('aria-label', 'Hide password');
        rpToggleBtn.querySelector('i').className = 'fas fa-eye-slash';
        updateResetStrength(pw);
        rpErrorBox.classList.remove('is-visible');
    });
    rpCopyBtn.addEventListener('click', async () => {
        const pw = rpPassEl.value;
        if (!pw) {
            AdminEMS.toast('Enter or generate a password first', 'error');
            return;
        }
        try {
            await navigator.clipboard.writeText(pw);
            AdminEMS.toast('Password copied to clipboard', 'success');
        } catch (err) {
            rpPassEl.select();
            document.execCommand('copy');
            AdminEMS.toast('Password copied', 'success');
        }
    });
    document.getElementById('rpRefreshSuggestions').addEventListener('click', renderResetSuggestions);

    window.resetPass = (userId) => {
        const u = usersById[Number(userId)];
        const label = u ? `${u.username || u.user_id || 'User'} (${u.user_id || '#' + userId})` : `User #${userId}`;
        rpUserIdEl.value = String(userId);
        rpSubEl.textContent = `Account: ${label}`;
        rpPassEl.value = '';
        rpPassEl.type = 'password';
        rpToggleBtn.setAttribute('aria-pressed', 'false');
        rpToggleBtn.setAttribute('aria-label', 'Show password');
        rpToggleBtn.querySelector('i').className = 'fas fa-eye';
        rpErrorBox.classList.remove('is-visible');
        rpErrorText.textContent = '';
        updateResetStrength('');
        renderResetSuggestions();
        resetPassModalEl.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        setTimeout(() => rpPassEl.focus(), 160);
    };

    document.getElementById('resetPassForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        rpErrorBox.classList.remove('is-visible');
        const userId = Number(rpUserIdEl.value);
        const pw = rpPassEl.value;
        if (pw.length < 6) {
            rpErrorText.textContent = 'Password must be at least 6 characters.';
            rpErrorBox.classList.add('is-visible');
            rpPassEl.focus();
            return;
        }
        rpSubmitBtn.disabled = true;
        rpSubmitBtn.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Updating...';
        try {
            await AdminEMS.api(API, { method: 'POST', body: { action: 'reset_password', user_id: userId, password: pw } });
            AdminEMS.toast('Password updated', 'success');
            closeResetPassModal();
        } catch (err) {
            rpErrorText.textContent = err.message;
            rpErrorBox.classList.add('is-visible');
            AdminEMS.toast(err.message, 'error');
        } finally {
            rpSubmitBtn.disabled = false;
            rpSubmitBtn.innerHTML = '<i class="fas fa-check" aria-hidden="true"></i> Update Password';
        }
    });

    window.deleteUser = async (userId) => {
        if (!confirm('Delete this user account?')) return;
        try {
            await AdminEMS.api(API, { method: 'POST', body: { action: 'delete', user_id: userId } });
            AdminEMS.toast('User deleted', 'success');
            loadUsers();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    };

    document.getElementById('btnAddUser').addEventListener('click', () => {
        const defaultRole = activeRoleFilter !== 'all' ? activeRoleFilter : 'student';
        openCreateDrawer(defaultRole);
    });

    document.getElementById('createUserForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        showFormError('');

        const firstName = firstNameEl.value.trim();
        const lastName = lastNameEl.value.trim();
        const uCard = uCardEl.value.trim();
        const email = uEmailEl.value.trim();
        const password = passEl.value;
        const role = roleInput.value;

        if (firstName.length < 2) {
            showFormError('First name must be at least 2 characters.');
            firstNameEl.focus();
            return;
        }
        if (password.length < 6) {
            showFormError('Password must be at least 6 characters.');
            passEl.focus();
            return;
        }

        const photoFile = uPhotoEl.files && uPhotoEl.files[0] ? uPhotoEl.files[0] : null;
        if (photoFile && photoFile.size > 10 * 1024 * 1024) {
            showFormError('Photo size must not exceed 10 MB.');
            uPhotoEl.focus();
            return;
        }

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Creating...';

        try {
            const fd = new FormData();
            fd.append('action', 'create');
            fd.append('first_name', firstName);
            fd.append('last_name', lastName);
            fd.append('user_id', uCard);
            fd.append('email', email);
            fd.append('phone', uPhoneEl.value.trim());
            fd.append('password', password);
            fd.append('role', role);

            if (role === 'student') {
                const lmcStart = uLmcStartDateEl.value || todayIso();
                const lmcEnd = uLmcEndDateEl.value || addDaysIso(lmcStart, 90);
                fd.append('joining_date', uJoiningDateEl.value || todayIso());
                fd.append('course', uCourseEl.value.trim());
                fd.append('batch_timing', uBatchTimingEl.value.trim());
                fd.append('father_name', uFatherNameEl.value.trim());
                fd.append('gender', uGenderEl.value);
                fd.append('date_of_birth', uDobEl.value);
                fd.append('state', uStateEl.value.trim());
                fd.append('pincode', uPincodeEl.value.trim());
                fd.append('address', uAddressEl.value.trim());
                fd.append('lmc_validation', uLmcValidationEl.value || 'Active');
                fd.append('lmc_start_date', lmcStart);
                fd.append('lmc_end_date', lmcEnd);
                if (photoFile) {
                    fd.append('photo', photoFile);
                }
            }

            const res = await AdminEMS.api(API, {
                method: 'POST',
                body: fd
            });
            const createdUid = res.data?.user_id ? ` (User ID: ${res.data.user_id})` : '';
            AdminEMS.toast(`User created${createdUid}`, 'success');
            closeUserModal();
            loadUsers();
        } catch (err) {
            showFormError(err.message);
            AdminEMS.toast(err.message, 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-user-plus" aria-hidden="true"></i> Create User';
        }
    });

    // Student View/Edit Modal handlers
    function openStudentModal() {
        studentDrawerEl.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    function closeStudentModal() {
        studentDrawerEl.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    document.getElementById('btnCloseStudentModal').addEventListener('click', closeStudentModal);
    document.getElementById('btnCancelStudentModal').addEventListener('click', closeStudentModal);
    studentDrawerEl.addEventListener('click', (e) => {
        if (e.target === studentDrawerEl) closeStudentModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && studentDrawerEl.classList.contains('is-open')) {
            closeStudentModal();
        }
    });

    function setSelectValueWithFallback(selectEl, val) {
        const cleanVal = String(val || '').trim();
        selectEl.querySelectorAll('option[data-legacy="1"]').forEach(o => o.remove());
        if (cleanVal !== '' && !Array.from(selectEl.options).some(o => o.value === cleanVal)) {
            const opt = document.createElement('option');
            opt.value = cleanVal;
            opt.textContent = cleanVal;
            opt.setAttribute('data-legacy', '1');
            selectEl.appendChild(opt);
        }
        selectEl.value = cleanVal;
    }

    function normalizeIsoDate(raw) {
        const s = String(raw || '').trim();
        if (/^\d{4}-\d{2}-\d{2}$/.test(s)) return s;
        const m = s.match(/^(\d{1,2})[\/\.-](\d{1,2})[\/\.-](\d{4})$/);
        if (m) return `${m[3]}-${m[2].padStart(2, '0')}-${m[1].padStart(2, '0')}`;
        return '';
    }

    document.getElementById('sLmcStartDate').addEventListener('change', (e) => {
        if (e.target.value) {
            document.getElementById('sLmcEndDate').value = addDaysIso(e.target.value, 90);
        }
    });

    async function openStudentRecord(id, readOnly = false) {
        try {
            const res = await AdminEMS.api(`${STUDENT_API}?id=${id}`);
            const s = res.data.student;
            const prefix = readOnly ? 'View Student' : 'Edit Student';
            document.getElementById('studentDrawerTitle').textContent = `${prefix}: ${s.u_f_name} ${s.u_l_name || ''} (${s.user_id})`;
            document.getElementById('sId').value = s.id;
            document.getElementById('sUCard').value = s.user_id || '';
            document.getElementById('sFName').value = s.u_f_name || '';
            document.getElementById('sLName').value = s.u_l_name || '';
            document.getElementById('sFather').value = s.u_father || '';
            document.getElementById('sPhone').value = s.u_phone || '';
            document.getElementById('sEmail').value = s.u_email || '';
            document.getElementById('sDob').value = normalizeIsoDate(s.u_birthday);
            document.getElementById('sGender').value = s.u_gender || '';
            setSelectValueWithFallback(document.getElementById('sCourse'), s.u_course);
            document.getElementById('sJoiningDate').value = normalizeIsoDate(s.u_aadhar);
            setSelectValueWithFallback(document.getElementById('sBatchTiming'), s.u_mother);
            const rawLmc = String(s.lmc_validation || s.u_family || 'Active').trim();
            const lmcLower = rawLmc.toLowerCase();
            document.getElementById('sLmcValidation').value =
                (lmcLower === 'approved' || lmcLower === 'active') ? 'Active' :
                (lmcLower === 'inactive' || lmcLower === 'rejected') ? 'InActive' : 'Pending';
            document.getElementById('sLmcStartDate').value = normalizeIsoDate(s.lmc_start_date);
            document.getElementById('sLmcEndDate').value = normalizeIsoDate(s.lmc_end_date);
            document.getElementById('sState').value = s.u_state || '';
            document.getElementById('sPincode').value = s.u_pincode || '';
            document.getElementById('sVillage').value = s.u_village || '';
            document.getElementById('sPhoto').value = '';
            document.getElementById('sPhotoCurrent').textContent = s.avatar_image
                ? `Current photo: ${s.avatar_image}`
                : 'JPG, PNG or WEBP up to 10 MB';

            const formEl = document.getElementById('studentForm');
            formEl.querySelectorAll('input, select, textarea').forEach((el) => {
                if (el.type !== 'hidden') {
                    el.disabled = readOnly;
                }
            });
            document.getElementById('btnSaveStudentModal').style.display = readOnly ? 'none' : '';
            document.getElementById('btnCancelStudentModal').textContent = readOnly ? 'Close' : 'Cancel';

            openStudentModal();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    }

    window.viewStudent = (id) => openStudentRecord(id, true);
    window.editStudent = (id) => openStudentRecord(id, false);

    document.getElementById('studentForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const sPhotoEl = document.getElementById('sPhoto');
        const photoFile = sPhotoEl.files && sPhotoEl.files[0] ? sPhotoEl.files[0] : null;
        if (photoFile && photoFile.size > 10 * 1024 * 1024) {
            AdminEMS.toast('Photo size must not exceed 10 MB.', 'error');
            sPhotoEl.focus();
            return;
        }

        const fd = new FormData();
        fd.append('action', 'update');
        fd.append('id', document.getElementById('sId').value);
        fd.append('user_id', document.getElementById('sUCard').value);
        fd.append('u_f_name', document.getElementById('sFName').value);
        fd.append('u_l_name', document.getElementById('sLName').value);
        fd.append('u_father', document.getElementById('sFather').value);
        fd.append('u_phone', document.getElementById('sPhone').value);
        fd.append('u_email', document.getElementById('sEmail').value);
        fd.append('u_birthday', document.getElementById('sDob').value);
        fd.append('u_gender', document.getElementById('sGender').value);
        fd.append('u_course', document.getElementById('sCourse').value);
        fd.append('u_aadhar', document.getElementById('sJoiningDate').value);
        fd.append('u_mother', document.getElementById('sBatchTiming').value);
        fd.append('lmc_validation', document.getElementById('sLmcValidation').value);
        fd.append('lmc_start_date', document.getElementById('sLmcStartDate').value);
        fd.append('lmc_end_date', document.getElementById('sLmcEndDate').value);
        fd.append('u_state', document.getElementById('sState').value);
        fd.append('u_pincode', document.getElementById('sPincode').value);
        fd.append('u_village', document.getElementById('sVillage').value);
        if (photoFile) {
            fd.append('photo', photoFile);
        }
        try {
            const res = await AdminEMS.api(STUDENT_API, { method: 'POST', body: fd });
            AdminEMS.toast(res.message, 'success');
            closeStudentModal();
            loadUsers();
        } catch (err) {
            AdminEMS.toast(err.message, 'error');
        }
    });

    document.getElementById('btnExportCsv').addEventListener('click', () => {
        const p = new URLSearchParams({ action: 'export', format: 'csv' });
        const q = searchInput.value.trim();
        if (q) p.set('q', q);
        window.location.href = `${STUDENT_API}?${p.toString()}`;
    });

    document.getElementById('btnExportExcel').addEventListener('click', () => {
        const p = new URLSearchParams({ action: 'export', format: 'excel' });
        const q = searchInput.value.trim();
        if (q) p.set('q', q);
        window.location.href = `${STUDENT_API}?${p.toString()}`;
    });

    const urlParams = new URLSearchParams(window.location.search);
    const initialRole = urlParams.get('role');
    if (initialRole && ['all', 'admin', 'employee', 'student'].includes(initialRole)) {
        applyRoleTabUI(initialRole);
    }
    if (urlParams.get('create') === '1') {
        openCreateDrawer(initialRole || 'student');
    }

    async function loadCourseOptions() {
        const sCourseEl = document.getElementById('sCourse');
        try {
            const res = await AdminEMS.api(COURSE_API);
            const courses = (res.data?.courses || []).filter(c => Number(c.is_active ?? 1) === 1);
            const optsHtml = '<option value="">Select course</option>' +
                courses.map(c => `<option value="${AdminEMS.esc(c.course_code)}">${AdminEMS.esc(c.title)}</option>`).join('');
            uCourseEl.innerHTML = optsHtml;
            sCourseEl.innerHTML = optsHtml;
        } catch (err) {
            uCourseEl.innerHTML = '<option value="">Select course</option>';
            sCourseEl.innerHTML = '<option value="">Select course</option>';
        }
    }

    loadCourseOptions();
    loadUsers();
});
</script>

<?php admin_render_footer(); ?>
