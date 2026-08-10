<?php
/**
 * Compact permission matrix partial for user add/edit.
 * Expects: $modules (list), $currentPerms (slug => row), $role (string for preset hint)
 */
use App\Models\Permission;

$permActions = Permission::PERM_ACTIONS;
$permActionShort = [
    'view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete',
    'submit' => 'Sub', 'approve' => 'App', 'release' => 'Rel', 'sign' => 'Sig',
    'void' => 'Void', 'export' => 'Exp', 'override' => 'Ovr',
];
$permActionLabels = [
    'view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete',
    'submit' => 'Submit', 'approve' => 'Approve', 'release' => 'Release', 'sign' => 'Sign',
    'void' => 'Void', 'export' => 'Export', 'override' => 'Override',
];

if (!function_exists('userFormPermChecked')) {
    function userFormPermChecked(array $perms, string $slug, string $action): bool
    {
        if (!isset($perms[$slug])) {
            return false;
        }
        // Same as Admin Permissions matrix: missing can_* keys (e.g. can_submit on
        // legacy fallback rows) must read as off without Undefined array key warnings.
        return (bool)($perms[$slug]['can_' . $action] ?? false);
    }
}
$modules = $modules ?? [];
$currentPerms = $currentPerms ?? [];
$lockedSlugs = ['users', 'permissions'];
?>
<div class="section-heading mt-2">Module permissions</div>
<p class="text-muted" style="font-size:0.85rem;">
  Override the role template below. Unchecking <em>View</em> clears all other flags for that module.
  Admin role bypasses this matrix.
</p>
<div class="table-responsive mb-2" style="max-height:320px;overflow:auto;border:1px solid #e9ecef;border-radius:6px;">
  <table class="table table-sm table-hover align-middle mb-0" style="font-size:0.75rem;">
    <thead class="table-light sticky-top">
      <tr>
        <th>Module</th>
        <?php foreach ($permActions as $act): ?>
        <th class="text-center px-1" style="white-space:nowrap;" title="<?= e($permActionLabels[$act]) ?>">
          <?= e($permActionShort[$act]) ?>
        </th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($modules as $mod):
        $slug = $mod['slug'];
        if (in_array($slug, $lockedSlugs, true)) {
            continue;
        }
    ?>
      <tr>
        <td>
          <strong><?= e($mod['name']) ?></strong>
          <div class="text-muted" style="font-size:0.68rem;"><code><?= e($slug) ?></code></div>
        </td>
        <?php foreach ($permActions as $act): ?>
        <td class="text-center px-1">
          <input type="checkbox" class="form-check-input user-perm-check"
                 name="perms[<?= e($slug) ?>][<?= $act ?>]" value="1"
                 <?= userFormPermChecked($currentPerms, $slug, $act) ? 'checked' : '' ?>
                 <?= $act !== 'view' ? 'data-depends-on="up-' . e($slug) . '-view"' : 'id="up-' . e($slug) . '-view"' ?>>
        </td>
        <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<script>
(function(){
  document.querySelectorAll('.user-perm-check[data-depends-on]').forEach(function(box){
    var viewId = box.getAttribute('data-depends-on');
    var viewBox = document.getElementById(viewId);
    if (!viewBox) return;
    function sync(){ if (!viewBox.checked) box.checked = false; box.disabled = !viewBox.checked; }
    viewBox.addEventListener('change', sync);
    sync();
  });
})();
</script>
