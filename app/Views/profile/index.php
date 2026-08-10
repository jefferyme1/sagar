<?php
function severityBadgePR(?string $sev): string {
    $map = [
        'info'     => 'bg-info',
        'warning'  => 'bg-warning text-dark',
        'critical' => 'bg-danger',
    ];
    $cls = $map[$sev] ?? 'bg-secondary';
    return '<span class="badge ' . $cls . '" style="font-size:0.68rem">' . ucfirst($sev ?? 'info') . '</span>';
}
function ukDateTimePR(?string $d): string {
    if (!$d) return '—';
    try { return (new DateTime($d))->format('d/m/Y H:i'); } catch (Exception $e) { return e($d); }
}
$roleColorsPR = [
    'admin' => 'primary', 'rp' => 'danger', 'deputy_rp' => 'danger',
    'qa' => 'info', 'warehouse' => 'warning', 'accounts' => 'success',
    'viewer' => 'secondary', 'inspector' => 'dark',
    'manager' => 'success', 'staff' => 'secondary',
];
?>

<?php flash('flash_success'); flash('flash_error'); ?>

<?php if ((int)(\App\Core\Session::get('must_change_password', 0)) === 1): ?>
<div class="alert alert-warning">
    <i class="bi bi-shield-lock me-2"></i>
    <strong>Password change required.</strong>
    Change your password below before using other portal modules (GDP access control).
</div>
<?php endif; ?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-person-circle me-2"></i>My Profile</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
                <li class="breadcrumb-item active">My Profile</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row g-4">
    <!-- Left column: identity summary card -->
    <div class="col-lg-4">
        <div class="form-card text-center">
            <div class="user-avatar mx-auto mb-3" style="width:72px;height:72px;font-size:1.6rem;">
                <?= strtoupper(substr($user['name'], 0, 2)) ?>
            </div>
            <h5 class="fw-bold mb-1"><?= e($user['name']) ?></h5>
            <div class="text-muted mb-2" style="font-size:0.85rem;"><?= e($user['email']) ?></div>
            <span class="badge bg-<?= $roleColorsPR[$user['role']] ?? 'secondary' ?> mb-3">
                <?= ucfirst(e($user['role'])) ?>
            </span>
            <hr>
            <div class="text-start" style="font-size:0.82rem;">
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">Account status</span>
                    <span class="badge badge-status-<?= e($user['status']) ?>"><?= ucfirst(e($user['status'])) ?></span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">Member since</span>
                    <span><?= ukDateTimePR($user['created_at']) ?></span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">User ID</span>
                    <span>#<?= (int)$user['id'] ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right column: editable sections -->
    <div class="col-lg-8">

        <!-- Section: Update profile details -->
        <form method="POST" action="<?= \App\Core\Url::base() ?>/profile" novalidate class="mb-4">
            <?php csrfField(); ?>
            <input type="hidden" name="section" value="details">
            <div class="form-card">
                <div class="section-heading"><i class="bi bi-person-lines-fill me-2"></i>Profile Details</div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                               name="name" value="<?= e($d['name']) ?>" maxlength="100">
                        <?php if (isset($errors['name'])): ?>
                        <div class="invalid-feedback"><?= e($errors['name']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                               name="email" value="<?= e($d['email']) ?>" maxlength="150">
                        <?php if (isset($errors['email'])): ?>
                        <div class="invalid-feedback"><?= e($errors['email']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i>Save Details
                    </button>
                </div>
            </div>
        </form>

        <!-- Section: Change password -->
        <form method="POST" action="<?= \App\Core\Url::base() ?>/profile" novalidate class="mb-4">
            <?php csrfField(); ?>
            <input type="hidden" name="section" value="password">
            <div class="form-card">
                <div class="section-heading"><i class="bi bi-shield-lock me-2"></i>Change Password</div>
                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label">Current Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>"
                               name="current_password" autocomplete="current-password">
                        <?php if (isset($errors['current_password'])): ?>
                        <div class="invalid-feedback"><?= e($errors['current_password']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">New Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>"
                               name="new_password" id="profileNewPwd" autocomplete="new-password">
                        <?php if (isset($errors['new_password'])): ?>
                        <div class="invalid-feedback"><?= e($errors['new_password']) ?></div>
                        <?php endif; ?>
                        <div style="font-size:0.75rem;color:#9ca3af;margin-top:4px;">Min 8 chars, uppercase + number.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                               name="confirm_password" autocomplete="new-password">
                        <?php if (isset($errors['confirm_password'])): ?>
                        <div class="invalid-feedback"><?= e($errors['confirm_password']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-key me-1"></i>Change Password
                    </button>
                </div>
            </div>
        </form>

        <!-- Section: MFA -->
        <div class="form-card">
            <div class="section-heading"><i class="bi bi-shield-lock me-2"></i>Multi-factor authentication (TOTP)</div>
            <?php if (!empty($errors['mfa_code'])): ?><div class="alert alert-danger"><?= e($errors['mfa_code']) ?></div><?php endif; ?>
            <?php if (!empty($user['mfa_enabled'])): ?>
              <p class="small text-success mb-2">MFA is <strong>enabled</strong><?= !empty($user['mfa_enrolled_at']) ? ' since ' . e($user['mfa_enrolled_at']) : '' ?>.</p>
              <form method="post" class="row g-2">
                <?php csrfField(); ?>
                <input type="hidden" name="section" value="mfa_disable">
                <div class="col-md-4"><input type="password" name="current_password" class="form-control" placeholder="Account password" required></div>
                <div class="col-md-4"><input type="text" name="mfa_code" class="form-control" placeholder="Authenticator code" required></div>
                <div class="col-md-4"><button class="btn btn-outline-danger w-100" type="submit">Disable MFA</button></div>
              </form>
            <?php else: ?>
              <p class="small text-muted">Protect high-risk approvals with an authenticator app (Google Authenticator, Authy, etc.).</p>
              <?php if (empty($mfaEnrollSecret)): ?>
              <form method="post">
                <?php csrfField(); ?>
                <input type="hidden" name="section" value="mfa_start">
                <button class="btn btn-primary" type="submit">Start MFA enrollment</button>
              </form>
              <?php else: ?>
              <p class="small">Secret (enter manually if needed): <code><?= e($mfaEnrollSecret) ?></code></p>
              <p class="small text-break">URI: <code><?= e($mfaUri) ?></code></p>
              <form method="post" class="row g-2">
                <?php csrfField(); ?>
                <input type="hidden" name="section" value="mfa_confirm">
                <div class="col-md-6"><input type="text" name="mfa_code" class="form-control" placeholder="6-digit code" required></div>
                <div class="col-md-6"><button class="btn btn-success w-100" type="submit">Confirm and enable MFA</button></div>
              </form>
              <?php endif; ?>
            <?php endif; ?>
        </div>

        <?php if (\App\Helpers\Auth::hasRpAuthority(false)): ?>
        <div class="form-card">
            <div class="section-heading"><i class="bi bi-person-badge me-2"></i>Temporary RP authority delegation</div>
            <p class="form-text">Requires electronic signature and MFA. Admin role alone cannot grant RP authority.</p>
            <?php if (!empty($errors['delegate'])): ?><div class="alert alert-danger"><?= e($errors['delegate']) ?></div><?php endif; ?>
            <form method="post" class="row g-2 mb-3">
              <?php csrfField(); ?>
              <input type="hidden" name="section" value="delegate_grant">
              <div class="col-md-4">
                <select name="delegate_user_id" class="form-select" required>
                  <option value="">— Delegate to —</option>
                  <?php foreach (($usersForDelegate ?? []) as $du): ?>
                  <option value="<?= (int)$du['id'] ?>"><?= e($du['name'] . ' (' . $du['email'] . ') — ' . $du['role']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3"><input type="date" name="ends_on" class="form-control" required min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+30 days')) ?>"></div>
              <div class="col-md-3"><input type="text" name="reason" class="form-control" placeholder="Reason (min 10 chars)" required></div>
              <div class="col-md-4">
                <select name="signature_id" class="form-select" required>
                  <option value="">— Signature profile —</option>
                  <?php foreach (($esignSignatures ?? []) as $sig): ?>
                  <option value="<?= (int)$sig['id'] ?>"><?= e($sig['signature_label'] ?? ('#' . $sig['id'])) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3"><input type="password" name="signature_phrase" class="form-control" placeholder="Signature phrase" required autocomplete="off"></div>
              <div class="col-md-3"><input type="password" name="esign_password" class="form-control" placeholder="Account password" required autocomplete="current-password"></div>
              <div class="col-md-2"><input type="text" name="mfa_code" class="form-control" placeholder="MFA code" inputmode="numeric" autocomplete="one-time-code"></div>
              <div class="col-md-2"><button class="btn btn-warning w-100" type="submit">Grant</button></div>
            </form>
            <?php if (!empty($delegations)): ?>
            <div class="table-responsive">
              <table class="table table-sm">
                <thead><tr><th>Delegate</th><th>Ends</th><th>Status</th><th>Reason</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($delegations as $dg): ?>
                  <tr>
                    <td><?= e($dg['delegate_name'] ?? '') ?></td>
                    <td><?= e($dg['ends_on'] ?? '') ?></td>
                    <td><?= e($dg['status'] ?? '') ?></td>
                    <td class="small"><?= e($dg['reason'] ?? '') ?></td>
                    <td>
                      <?php if (($dg['status'] ?? '') === 'active' && (int)$dg['delegator_user_id'] === (int)$user['id']): ?>
                      <form method="post" class="d-inline">
                        <?php csrfField(); ?>
                        <input type="hidden" name="section" value="delegate_revoke">
                        <input type="hidden" name="delegation_id" value="<?= (int)$dg['id'] ?>">
                        <button class="btn btn-sm btn-outline-secondary" type="submit">Revoke</button>
                      </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Section: Recent activity (read-only, own account only) -->
        <div class="form-card">
            <div class="section-heading"><i class="bi bi-clock-history me-2"></i>Your Recent Activity</div>
            <?php if (empty($recentActivity)): ?>
            <p class="text-muted mb-0" style="font-size:0.85rem;">No recent activity recorded yet.</p>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th style="font-size:0.75rem;">Date/Time</th>
                            <th style="font-size:0.75rem;">Action</th>
                            <th style="font-size:0.75rem;">Module</th>
                            <th style="font-size:0.75rem;">Description</th>
                            <th style="font-size:0.75rem;">Severity</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentActivity as $act): ?>
                        <tr>
                            <td style="font-size:0.8rem;white-space:nowrap;"><?= ukDateTimePR($act['created_at']) ?></td>
                            <td style="font-size:0.8rem;"><?= e($act['action']) ?></td>
                            <td style="font-size:0.8rem;"><?= e($act['module']) ?></td>
                            <td style="font-size:0.8rem;"><?= e($act['description']) ?></td>
                            <td><?= severityBadgePR($act['severity'] ?? null) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var newPwd = document.getElementById('profileNewPwd');
    if (!newPwd) return;
    var form = newPwd.closest('form');
    form.addEventListener('submit', function () {
        // Basic client-side sanity check only — server re-validates.
    });
});
</script>
