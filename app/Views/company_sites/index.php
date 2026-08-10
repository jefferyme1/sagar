<?php
function csd($d){return (!$d||$d==='0000-00-00')?'—':e(date('d/m/Y',strtotime($d)));}
?>
<div class="page-header">
  <div>
    <h1><i class="bi bi-buildings me-2"></i>Company &amp; Sites</h1>
    <p class="text-muted mb-0">Company profile, WDA(H) licences with conditions, site profiles, continuity and emergency contacts.</p>
  </div>
  <div class="d-flex gap-2">
    <?php if (hasAccess('company_sites','create')): ?>
    <a href="<?= \App\Core\Url::base() ?>/company-profile/create" class="btn btn-primary">Add Company</a>
    <a href="<?= \App\Core\Url::base() ?>/wda-licence/create" class="btn btn-outline-primary">New WDA Licence</a>
    <?php endif; ?>
    <a href="<?= \App\Core\Url::base() ?>/site-contractor/create" class="btn btn-outline-primary">Assign Contractor</a>
    <a href="<?= \App\Core\Url::base() ?>/company-site/create" class="btn btn-outline-primary">New Site</a>
  </div>
</div>
<?php flash('flash_success'); flash('flash_error'); ?>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="table-card">
      <div class="card-header">Company Profile</div>
      <p class="small text-muted px-3 mb-0 pt-2">active↔inactive. Open hub for sites, licences, contractors and documents.</p>
      <table class="table">
        <?php foreach ($companies as $c): ?>
        <?php
          $cStatus = (string)($c['status'] ?? 'active');
          $cNext = \App\Models\CompanySite::COMPANY_TRANSITIONS[$cStatus] ?? [];
        ?>
        <tr>
          <td>
            <a href="<?= \App\Core\Url::base() ?>/company-profile/<?= (int)$c['id'] ?>" class="fw-semibold text-decoration-none"><?= e($c['company_name']) ?></a>
            <?php if (!empty($c['company_type'])): ?>
            <span class="badge bg-light text-dark border ms-1"><?= e(\App\Models\CompanySite::COMPANY_TYPES[$c['company_type']] ?? $c['company_type']) ?></span>
            <?php endif; ?>
            <br>
            <?= e($c['company_email']) ?> · <?= e($c['company_phone']) ?><br>
            RP: <?= e($c['rp_name']) ?> / <?= e($c['rp_email']) ?>
          </td>
          <td>
            <span class="badge bg-secondary"><?= e(\App\Models\CompanySite::COMPANY_STATUS[$cStatus] ?? $cStatus) ?></span>
            <?php if (hasAccess('company_sites','edit')): ?>
            <div class="mt-1 d-flex flex-wrap gap-1">
              <?php foreach ($cNext as $to): ?>
              <form method="POST" class="d-inline">
                <?php csrfField(); ?>
                <input type="hidden" name="company_id" value="<?= (int)$c['id'] ?>">
                <input type="hidden" name="advance_company_status" value="<?= e($to) ?>">
                <button class="btn btn-sm btn-outline-primary">→ <?= e(\App\Models\CompanySite::COMPANY_STATUS[$to] ?? $to) ?></button>
              </form>
              <?php endforeach; ?>
              <a class="btn btn-sm btn-outline-primary" href="<?= \App\Core\Url::base() ?>/company-profile/<?= (int)$c['id'] ?>">Hub</a>
              <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/company-profile/<?= (int)$c['id'] ?>/edit">Edit</a>
            </div>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="table-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>WDA(H) Licences</span>
        <?php if (hasAccess('company_sites','create')): ?>
        <a class="btn btn-sm btn-primary" href="<?= \App\Core\Url::base() ?>/wda-licence/create">Add</a>
        <?php endif; ?>
      </div>
      <table class="table" style="font-size:0.84rem;">
        <?php if (empty($licences)): ?>
        <tr><td class="text-muted">No WDA licences yet.</td></tr>
        <?php else: foreach ($licences as $l): ?>
        <tr>
          <td>
            <a href="<?= \App\Core\Url::base() ?>/wda-licence/<?= (int)$l['id'] ?>" class="fw-semibold text-decoration-none"><?= e($l['licence_number']) ?></a><br>
            <?= e($l['licence_holder']) ?>
            <?php if (!empty($l['conditions_active'])): ?>
            <div class="text-muted" style="font-size:0.72rem;"><?= (int)$l['conditions_active'] ?> condition(s) marked as applying</div>
            <?php endif; ?>
            <?php if (!empty($l['site_names'])): ?>
            <div class="text-muted" style="font-size:0.72rem;">Sites: <?= e($l['site_names']) ?></div>
            <?php endif; ?>
          </td>
          <td>
            Review <?= csd($l['review_date'] ?? null) ?><br>
            Exp <?= csd($l['expiry_date'] ?? null) ?><br>
            <?= e($l['status']) ?>
            <?php if (hasAccess('company_sites','edit') && ($l['status'] ?? '') !== 'void'): ?>
            <div class="mt-1"><a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/wda-licence/<?= (int)$l['id'] ?>/edit">Edit</a></div>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </table>
    </div>
  </div>
</div>
<div class="table-card mt-3">
  <div class="card-header">Site Profiles</div>
  <table class="table" style="font-size:.84rem">
    <thead><tr><th>Site</th><th>Type</th><th>Responsible</th><th>Fridge/Logger</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($sites as $s): ?>
      <tr>
        <td>
          <a href="<?= \App\Core\Url::base() ?>/company-site/<?= (int)$s['id'] ?>"><?= e($s['site_name']) ?></a>
          <?php if (!empty($s['site_code'])): ?><br><small class="text-muted"><?= e($s['site_code']) ?></small><?php endif; ?>
          <br><small><?= e($s['address']) ?></small>
        </td>
        <td><?= e($s['site_type']) ?></td>
        <td><?= e($s['responsible_user_name'] ?: '—') ?></td>
        <td><?= $s['fridge_available'] ? 'Fridge ' : '' ?><?= $s['logger_available'] ? 'Logger' : '' ?></td>
        <td><?= e($s['status']) ?></td>
        <td><a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/company-site/<?= (int)$s['id'] ?>/edit">Edit</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<div class="row g-3 mt-1">
  <div class="col-lg-6">
    <div class="table-card">
      <div class="card-header">Business Continuity</div>
      <table class="table">
        <?php foreach ($continuity as $b): ?>
        <tr><td><?= e($b['scenario_type']) ?><br><?= e($b['site_name']) ?></td><td>Next review <?= csd($b['next_review_date']) ?></td></tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="table-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Emergency Contacts</span>
        <?php if (hasAccess('company_sites','create')): ?>
        <a class="btn btn-sm btn-primary" href="<?= \App\Core\Url::base() ?>/emergency-contact/create">Add</a>
        <?php endif; ?>
      </div>
      <p class="small text-muted px-3 mb-0 pt-2">Site via picker (site_id). SoftLifecycle void — list excludes void; hard delete blocked.</p>
      <table class="table">
        <?php if (empty($contacts)): ?>
        <tr><td class="text-muted">No emergency contacts yet.</td></tr>
        <?php else: foreach ($contacts as $e): ?>
        <tr>
          <td>
            <?= e($e['contact_name']) ?><br>
            <?= e($e['role']) ?>
            <div class="text-muted" style="font-size:0.72rem;"><?= e($e['site_name'] ?: '—') ?></div>
          </td>
          <td>
            <?= e($e['phone'] ?: '—') ?><br>
            <?= e($e['availability'] ?: '') ?>
            <?php if (hasAccess('company_sites','void') && ($e['status'] ?? 'active') !== 'void'): ?>
            <div class="mt-1 d-flex flex-wrap gap-1">
              <?php if (hasAccess('company_sites','edit')): ?>
              <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/emergency-contact/<?= (int)$e['id'] ?>/edit">Edit</a>
              <?php endif; ?>
              <form method="POST" class="d-inline" onsubmit="var r=prompt('Void this emergency contact?\nMandatory reason:'); if(!r||!r.trim()){alert('Reason required');return false;} this.querySelector('[name=void_reason]').value=r.trim(); return true;">
                <?php csrfField(); ?>
                <input type="hidden" name="void_id" value="<?= (int)$e['id'] ?>">
                <input type="hidden" name="void_reason" value="">
                <button class="btn btn-sm btn-outline-warning" type="submit">Void</button>
              </form>
            </div>
            <?php elseif (hasAccess('company_sites','edit') && ($e['status'] ?? 'active') !== 'void'): ?>
            <div class="mt-1 d-flex flex-wrap gap-1">
              <a class="btn btn-sm btn-outline-secondary" href="<?= \App\Core\Url::base() ?>/emergency-contact/<?= (int)$e['id'] ?>/edit">Edit</a>
            </div>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </table>
    </div>
  </div>
</div>
