<?php flash('flash_error'); ?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-person-gear me-2"></i>Edit User</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= \App\Core\Url::base() ?>/user">Users</a></li>
                <li class="breadcrumb-item active"><?= e($user['name']) ?></li>
            </ol>
        </nav>
    </div>
    <a href="<?= \App\Core\Url::base() ?>/user" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<form method="POST" action="<?= \App\Core\Url::base() ?>/user/<?= $id ?>/edit" novalidate>
    <?php csrfField(); ?>
    <div class="form-card" style="max-width:920px;">
        <div class="section-heading">Edit User Account</div>

        <?php if ($isSelf): ?>
        <div class="alert alert-info d-flex align-items-center gap-2 py-2 mb-3" style="font-size:0.85rem;">
            <i class="bi bi-info-circle-fill flex-shrink-0"></i>
            You are editing your own account. Your role cannot be changed.
        </div>
        <?php endif; ?>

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
            <div class="col-md-6">
                <label class="form-label">
                    New Password
                    <span class="text-muted" style="font-size:0.75rem;">(leave blank to keep current)</span>
                </label>
                <div class="input-group">
                    <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                           name="password" id="editPwd" placeholder="Enter new password to change">
                    <button type="button" class="btn btn-outline-secondary" id="toggleEditPwd">
                        <i class="bi bi-eye"></i>
                    </button>
                    <?php if (isset($errors['password'])): ?>
                    <div class="invalid-feedback"><?= e($errors['password']) ?></div>
                    <?php endif; ?>
                </div>
                <?php if (empty($errors['password'])): ?>
                <div style="font-size:0.75rem;color:#9ca3af;margin-top:4px;">Min 8 chars, uppercase + number.</div>
                <?php endif; ?>
            </div>
            <div class="col-md-3">
                <label class="form-label">Role</label>
                <select class="form-select <?= isset($errors['role']) ? 'is-invalid' : '' ?>"
                        name="role" id="userRoleSelect" <?= $isSelf ? 'disabled' : '' ?>>
                    <?php foreach (\App\Models\User::ROLES as $rk => $rl): ?>
                    <option value="<?= e($rk) ?>" <?= $d['role'] === $rk ? 'selected' : '' ?>><?= e($rl) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($isSelf): ?>
                <input type="hidden" name="role" value="<?= e($user['role']) ?>">
                <?php endif; ?>
                <?php if (isset($errors['role'])): ?>
                <div class="invalid-feedback"><?= e($errors['role']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <?php $allowedStatuses = $allowedStatuses ?? ['active', 'inactive']; ?>
                <select class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>" name="status" <?= $isSelf ? 'disabled' : '' ?>>
                    <?php foreach ($allowedStatuses as $k): ?>
                    <option value="<?= e($k) ?>" <?= ($d['status'] ?? '') === $k ? 'selected' : '' ?>><?= e(\App\Models\User::STATUSES[$k] ?? ucfirst($k)) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['status'])): ?><div class="invalid-feedback d-block"><?= e($errors['status']) ?></div><?php endif; ?>
                <?php if (!empty($user['status_changed_at'])): ?>
                <div class="form-text">Status changed: <?= e($user['status_changed_at']) ?></div>
                <?php endif; ?>
                <?php if ($isSelf): ?>
                <input type="hidden" name="status" value="<?= e($user['status']) ?>">
                <div class="form-text">You cannot change your own status.</div>
                <?php else: ?>
                <div class="form-text">Use Advance below, or one legal step here. Void uses SoftLifecycle.</div>
                <?php endif; ?>
            </div>
            <div class="col-md-4" id="inspectorUntilWrap">
                <label class="form-label">Inspector access until</label>
                <input type="date" name="inspector_access_until" class="form-control <?= isset($errors['inspector_access_until']) ? 'is-invalid' : '' ?>"
                       value="<?= e($d['inspector_access_until'] ?? '') ?>" <?= $isSelf ? 'disabled' : '' ?>>
                <div class="form-text">Optional. Inspector portal blocked after this date.</div>
                <?php if (!empty($errors['inspector_access_until'])): ?><div class="invalid-feedback d-block"><?= e($errors['inspector_access_until']) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="mt-3 p-3 rounded" style="background:#f8fafc;border:1px solid #e9ecef;font-size:0.82rem;">
            <strong>Role guide:</strong>
            <ul class="mb-0 mt-1" style="padding-left:18px;">
                <?php foreach (\App\Models\User::ROLE_DESCRIPTIONS as $rk => $desc): ?>
                <li><strong><?= e(\App\Models\User::ROLES[$rk] ?? $rk) ?></strong> — <?= e($desc) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <?php
        $nextStatuses = $nextStatuses ?? [];
        if (!$isSelf && !empty($nextStatuses)):
        ?>
        <div class="form-card mb-3 mt-3">
            <div class="section-heading">Advance status</div>
            <p class="small text-muted mb-2">active↔inactive. Inactive users cannot log in. Void uses SoftLifecycle from the list.</p>
            <?php foreach ($nextStatuses as $to): ?>
            <form method="POST" class="d-inline-block me-2 mb-2">
                <?php csrfField(); ?>
                <input type="hidden" name="advance_status" value="<?= e($to) ?>">
                <button class="btn btn-sm btn-outline-primary">→ <?= e(\App\Models\User::STATUSES[$to] ?? $to) ?></button>
            </form>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($sites)): ?>
        <hr class="my-4">
        <div class="section-heading">Site Assignments</div>
        <p class="text-muted" style="font-size:0.85rem;">Controls which site-linked records this user can see (premises, workflow tasks, validation packs, etc.). Admins remain unscoped. System role above is global ACL.</p>
        <div class="table-responsive mb-2">
          <table class="table table-sm" id="siteAssignTable">
            <thead><tr><th>Site</th><th>Role at site</th><th>Primary</th><th></th></tr></thead>
            <tbody>
              <?php
              $assignRows = $assignments ?? [];
              if (!$assignRows) {
                  $assignRows = [['site_id' => '', 'role_at_site' => $d['role'], 'is_primary' => 1]];
              }
              foreach ($assignRows as $a):
              ?>
              <tr>
                <td>
                  <select name="site_id[]" class="form-select form-select-sm">
                    <option value="">— none —</option>
                    <?php foreach ($sites as $s): ?>
                      <option value="<?= (int)$s['id'] ?>" <?= (int)($a['site_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>>
                        <?= e(($s['site_code'] ? $s['site_code'] . ' · ' : '') . $s['site_name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td>
                  <select name="role_at_site[]" class="form-select form-select-sm">
                    <?php foreach (\App\Models\UserSiteAssignment::ROLES as $rk => $rl): ?>
                      <option value="<?= e($rk) ?>" <?= ($a['role_at_site'] ?? '') === $rk ? 'selected' : '' ?>><?= e($rl) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td class="text-center">
                  <input type="radio" name="primary_site_id" value="<?= (int)($a['site_id'] ?? 0) ?>" <?= !empty($a['is_primary']) ? 'checked' : '' ?> onchange="this.value=this.closest('tr').querySelector('[name=&quot;site_id[]&quot;]').value">
                </td>
                <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()">×</button></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addSiteRow()">Add site</button>
        <script>
        function addSiteRow(){
          var tb=document.querySelector('#siteAssignTable tbody');
          var tr=tb.querySelector('tr').cloneNode(true);
          tr.querySelectorAll('select').forEach(function(s){s.selectedIndex=0;});
          tr.querySelector('input[type=radio]').checked=false;
          tr.querySelector('input[type=radio]').value='';
          tb.appendChild(tr);
        }
        document.querySelector('#siteAssignTable').addEventListener('change', function(e){
          if(e.target.name==='site_id[]'){
            var radio=e.target.closest('tr').querySelector('input[type=radio]');
            radio.value=e.target.value;
          }
        });
        </script>
        <?php endif; ?>

        <?php if (($d['role'] ?? '') !== 'admin'): ?>
        <hr class="my-4">
        <?php
        $modules = $modules ?? [];
        $currentPerms = $currentPerms ?? [];
        require __DIR__ . '/_perm_matrix.php';
        ?>
        <?php endif; ?>

        <hr class="my-4">
        <div class="d-flex justify-content-between align-items-center">
            <small class="text-muted">
                <i class="bi bi-clock me-1"></i>
                Account created: <?= e($user['created_at']) ?>
            </small>
            <div class="d-flex gap-2">
                <a href="<?= \App\Core\Url::base() ?>/user" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle me-1"></i>Save Changes
                </button>
            </div>
        </div>
    </div>
</form>

<script>
document.getElementById('toggleEditPwd').addEventListener('click', function () {
    var input = document.getElementById('editPwd');
    var icon  = this.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
});
(function(){
  var sel = document.getElementById('userRoleSelect');
  var wrap = document.getElementById('inspectorUntilWrap');
  if (!sel || !wrap) return;
  function sync(){ wrap.style.display = sel.value === 'inspector' ? '' : 'none'; }
  sel.addEventListener('change', sync); sync();
})();
</script>
