<?php
use App\Models\Permission;

$permActions = Permission::PERM_ACTIONS;
$permActionLabels = [
    'view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete',
    'submit' => 'Submit', 'approve' => 'Approve', 'release' => 'Release', 'sign' => 'Sign',
    'void' => 'Void', 'export' => 'Export', 'override' => 'Override',
];
$permActionShort = [
    'view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete',
    'submit' => 'Sub', 'approve' => 'App', 'release' => 'Rel', 'sign' => 'Sig',
    'void' => 'Void', 'export' => 'Exp', 'override' => 'Ovr',
];

// Local permission lookup helper (suffixed to avoid collisions with
// App\Helpers\Auth::hasAccess, which is the live RBAC check — this is
// purely for rendering the checkbox states of the matrix being edited).
function permMatrixChecked(array $perms, string $slug, string $action): bool {
    if (!isset($perms[$slug])) {
        return $action === 'view'; // legacy default: view=1, everything else=0
    }
    // Extended columns (can_submit, can_void, …) may be absent on older DB rows /
    // fallback SELECTs — treat missing flags as off without PHP warnings.
    return (bool)($perms[$slug]['can_' . $action] ?? false);
}

function permissionModuleGroup(array $mod): string {
    $slug = $mod['slug'];
    $groups = [
        'Core / Admin' => ['dashboard','dashboard_analytics','rp_portal','inspector_portal','users','permissions','activity_log','notifications','site_settings','system_health','reports'],
        'Company & Sites' => ['company_sites','mhra_inspections'],
        'Customers / Suppliers / Contacts' => ['suppliers','supplier_categories','customers','qualifications','account_reopenings','technical_agreements','contact_directory','communication_logs'],
        'Products / Stock / Orders' => ['products','stock_batches','stock_transfers','non_saleable_stock','sales_orders','dispatches','transport_providers','purchase_requests','goods_receivings','purchase_orders','deliveries','returns'],
        'GDP Compliance / QMS' => ['deviations','capas','change_controls','sops','document_controls','evidence_attachments','forms_templates','risk_assessments','complaints','recalls','recall_finder','falsified_medicines','defective_stock','audits','gdp_gap_analysis','inspection_packs'],
        'People & Training' => ['training_matrix','sop_signoffs','training_records','external_certificates','electronic_signatures'],
        'Premises & Equipment' => ['premises_equipment','temperature_mappings','temperature_reviews','premises_checks','cleaning_logs','pest_control_logs','fire_safety_records','cold_chain_imports'],
        'Accounts & Tax' => ['accounts_finance','customer_invoices','supplier_invoices','contractor_invoices','tax_categories','asset_purchases','credit_notes','account_statements','export_history','accounting_integrations','secure_credentials','invoices','contracts'],
        'Advanced / Automation' => ['advanced_tools','ai_assistant','qr_trace','email_reminders','email_templates','scheduled_jobs','data_imports','it_portal_admin'],
    ];
    foreach ($groups as $label => $slugs) {
        if (in_array($slug, $slugs, true)) return $label;
    }
    return 'Other Modules';
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0"><i class="bi bi-shield-lock me-2 text-primary"></i>User Permissions</h2>
        <p class="text-muted mb-0">Set module-level access for each user</p>
    </div>
</div>

<?php flash('flash_success'); flash('flash_error'); ?>

<div class="row g-4">
    <!-- User selector sidebar -->
    <div class="col-lg-3">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-primary text-white fw-semibold">
                <i class="bi bi-people me-1"></i> Select User
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($users as $u): ?>
                <a href="<?= \App\Core\Url::base() ?>/permission?user_id=<?= $u['id'] ?>"
                   class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= $u['id'] == $selectedUserId ? 'active' : '' ?>">
                    <div>
                        <div class="fw-semibold"><?= e($u['name']) ?></div>
                        <small class="<?= $u['id'] == $selectedUserId ? 'text-white-50' : 'text-muted' ?>"><?= e($u['email']) ?></small>
                    </div>
                    <span class="badge <?= $u['id'] == $selectedUserId ? 'bg-white text-primary' : 'bg-primary' ?>">
                        <?= e(ucfirst($u['role'])) ?>
                    </span>
                </a>
                <?php endforeach; ?>
                <?php if (empty($users)): ?>
                <div class="list-group-item text-muted text-center py-3">No non-admin users found</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Permissions matrix -->
    <div class="col-lg-9">
        <?php if ($selectedUserId && $selectedUser): ?>
        <div class="card shadow-sm border-0">
            <div class="card-header d-flex justify-content-between align-items-center bg-white border-bottom">
                <div>
                    <h5 class="mb-0"><?= e($selectedUser['name']) ?></h5>
                    <small class="text-muted"><?= e($selectedUser['email']) ?> &bull; <?= ucfirst(e($selectedUser['role'])) ?></small>
                </div>
                <span class="badge bg-success">Editing Permissions</span>
            </div>
            <div class="card-body p-0">
                <form method="POST" action="<?= \App\Core\Url::base() ?>/permission/save">
                    <?php csrfField(); ?>
                    <input type="hidden" name="user_id" value="<?= $selectedUserId ?>">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:22%">Module</th>
                                    <?php foreach ($permActions as $act): ?>
                                    <th class="text-center px-1" style="font-size:0.72rem;white-space:nowrap;"
                                        title="<?= e($permActionLabels[$act]) ?>">
                                        <?= e($permActionShort[$act]) ?>
                                    </th>
                                    <?php endforeach; ?>
                                    <th class="text-center">
                                        <a href="#" id="toggleAll" class="text-decoration-none small text-primary">All</a>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $lastGroup = null; ?>
                                <?php foreach ($modules as $mod):
                                    $group = permissionModuleGroup($mod);
                                    if ($group !== $lastGroup):
                                        $lastGroup = $group;
                                ?>
                                <tr class="table-primary">
                                    <td colspan="<?= count($permActions) + 2 ?>" class="fw-semibold text-uppercase" style="font-size:0.78rem;letter-spacing:.04em;">
                                        <i class="bi bi-folder2-open me-2"></i><?= e($group) ?>
                                    </td>
                                </tr>
                                <?php endif; ?>
                                <?php
                                    // Skip 'permissions' and 'users' module — admin only, always locked
                                    $locked = in_array($mod['slug'], ['users', 'permissions']);
                                ?>
                                <tr class="<?= $locked ? 'table-secondary' : '' ?>">
                                    <td>
                                        <i class="bi bi-<?= e($mod['icon']) ?> me-2 text-primary"></i>
                                        <strong><?= e($mod['name']) ?></strong>
                                        <span class="badge bg-light text-dark border ms-1" style="font-size:0.66rem;">Sub-module</span>
                                        <?php if ($locked): ?>
                                            <span class="badge bg-danger ms-1 small">Admin Only</span>
                                        <?php endif; ?>
                                        <div class="text-muted small"><?= e($mod['description']) ?></div>
                                        <div class="text-muted" style="font-size:0.68rem;"><code><?= e($mod['slug']) ?></code></div>
                                    </td>
                                    <?php foreach ($permActions as $act): ?>
                                    <td class="text-center px-1">
                                        <?php if ($locked): ?>
                                            <i class="bi bi-lock text-muted"></i>
                                        <?php else: ?>
                                        <div class="form-check d-flex justify-content-center">
                                            <input class="form-check-input perm-check" type="checkbox"
                                                name="perms[<?= $mod['slug'] ?>][<?= $act ?>]"
                                                value="1"
                                                <?= permMatrixChecked($currentPerms, $mod['slug'], $act) ? 'checked' : '' ?>
                                                <?= $act !== 'view' ? 'data-depends-on="'.$mod['slug'].'-view"' : 'id="'.$mod['slug'].'-view"' ?>
                                                >
                                        </div>
                                        <?php endif; ?>
                                    </td>
                                    <?php endforeach; ?>
                                    <td class="text-center">
                                        <?php if (!$locked): ?>
                                        <a href="#" class="toggle-row text-muted small" data-slug="<?= $mod['slug'] ?>">All</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                        <small class="text-muted"><i class="bi bi-info-circle me-1"></i>Changes take effect on user's next page load.</small>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-save me-1"></i> Save Permissions
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php else: ?>
        <div class="card shadow-sm border-0">
            <div class="card-body text-center py-5 text-muted">
                <i class="bi bi-shield-lock display-4 mb-3 d-block"></i>
                <h5>No users available</h5>
                <p>Add non-admin users to manage their permissions.</p>
                <a href="<?= \App\Core\Url::base() ?>/user/create" class="btn btn-primary">Add User</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Toggle all checkboxes for a row
document.querySelectorAll('.toggle-row').forEach(function(link) {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        var slug = this.dataset.slug;
        var boxes = document.querySelectorAll('input[name^="perms[' + slug + ']"]');
        var anyUnchecked = Array.from(boxes).some(b => !b.checked);
        boxes.forEach(b => b.checked = anyUnchecked);
    });
});

// Toggle ALL
var allOn = false;
document.getElementById('toggleAll').addEventListener('click', function(e) {
    e.preventDefault();
    allOn = !allOn;
    document.querySelectorAll('.perm-check').forEach(b => b.checked = allOn);
    this.textContent = allOn ? 'Uncheck All' : 'Toggle All';
});

// If view is unchecked, uncheck all other permission flags too
document.querySelectorAll('[id$="-view"]').forEach(function(viewBox) {
    viewBox.addEventListener('change', function() {
        if (!this.checked) {
            var slug = this.id.replace('-view','');
            document.querySelectorAll('[data-depends-on="'+slug+'-view"]').forEach(b => b.checked = false);
        }
    });
});
</script>
