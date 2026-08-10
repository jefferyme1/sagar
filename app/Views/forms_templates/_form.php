<?php
use App\Models\FormTemplate;
$allowedStatuses = $allowedStatuses ?? array_keys(FormTemplate::CREATE_STATUSES);
$categoryOptions = FormTemplate::CATEGORIES;
$moduleOptions = FormTemplate::MODULES;
?>
<?php if (!empty($errors['db'])): ?><div class="alert alert-danger"><?= e($errors['db']) ?></div><?php endif; ?>
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Form / Template Name *</label>
        <input type="text" name="form_name" class="form-control <?= isset($errors['form_name'])?'is-invalid':'' ?>" value="<?= e($d['form_name'] ?? '') ?>" required>
        <?php if(isset($errors['form_name'])): ?><div class="invalid-feedback"><?= e($errors['form_name']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-3">
        <label class="form-label">Template code</label>
        <input type="text" name="template_code" class="form-control" value="<?= e($d['template_code'] ?? '') ?>" placeholder="e.g. GRN-CHK" maxlength="50">
        <div class="form-text">Used when issuing blank copies (code + date filename).</div>
    </div>
    <div class="col-md-3">
        <label class="form-label">Category / type *</label>
        <select name="category" class="form-select <?= isset($errors['category'])?'is-invalid':'' ?>" required>
            <?php foreach($categoryOptions as $key=>$label): ?><option value="<?= e($key) ?>" <?= ($d['category']??'')===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <?php if(isset($errors['category'])): ?><div class="invalid-feedback"><?= e($errors['category']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-3">
        <label class="form-label">Version *</label>
        <input type="text" name="version" class="form-control <?= isset($errors['version'])?'is-invalid':'' ?>" value="<?= e($d['version'] ?? '1.0') ?>" required>
        <?php if(isset($errors['version'])): ?><div class="invalid-feedback"><?= e($errors['version']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-4">
        <label class="form-label">Applicable Module *</label>
        <select name="applicable_module" class="form-select <?= isset($errors['applicable_module'])?'is-invalid':'' ?>" required>
            <?php foreach($moduleOptions as $key=>$label): ?><option value="<?= e($key) ?>" <?= ($d['applicable_module']??'')===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <?php if(isset($errors['applicable_module'])): ?><div class="invalid-feedback"><?= e($errors['applicable_module']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-4">
        <label class="form-label">Linked Controlled Document</label>
        <select name="linked_document_id" class="form-select">
            <option value="">— none —</option>
            <?php foreach($documents as $doc): ?><option value="<?= (int)$doc['id'] ?>" <?= (int)($d['linked_document_id']??0)===(int)$doc['id']?'selected':'' ?>><?= e($doc['document_number'].' v'.$doc['version'].' — '.$doc['title']) ?></option><?php endforeach; ?>
        </select>
        <div class="form-text">Use this when the master PDF/Word file is controlled in Document Control.</div>
    </div>
    <div class="col-md-4">
        <label class="form-label">Site (FK)</label>
        <select name="site_id" class="form-select <?= isset($errors['site_id'])?'is-invalid':'' ?>">
            <option value="">— Company-wide / Unassigned —</option>
            <?php foreach (($sites ?? []) as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= (int)($d['site_id']??0)===(int)$s['id']?'selected':'' ?>><?= e($s['site_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if(isset($errors['site_id'])): ?><div class="invalid-feedback"><?= e($errors['site_id']) ?></div><?php endif; ?>
        <div class="form-text">Leave blank for company-wide forms/templates.</div>
    </div>
    <div class="col-md-2">
        <label class="form-label">Review Date</label>
        <input type="date" name="review_date" class="form-control" value="<?= e($d['review_date'] ?? '') ?>">
    </div>
    <div class="col-md-2">
        <label class="form-label">Status *</label>
        <select name="status" class="form-select <?= isset($errors['status'])?'is-invalid':'' ?>" required>
            <?php foreach ($allowedStatuses as $key): ?>
            <option value="<?= e($key) ?>" <?= ($d['status']??'')===$key?'selected':'' ?>><?= e(FormTemplate::STATUSES[$key] ?? $key) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if(isset($errors['status'])): ?><div class="invalid-feedback"><?= e($errors['status']) ?></div><?php endif; ?>
        <div class="form-text">One step only.</div>
    </div>
    <div class="col-md-6">
        <label class="form-label">Upload controlled blank (PDF / DOCX)</label>
        <?php
          $saName = 'template_file';
          $saId = 'forms_template_file';
          $saAccept = '.pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document';
          $saRequired = false;
          $saInvalidClass = isset($errors['template_file']) ? 'is-invalid' : '';
          $saAriaLabel = 'Forms template PDF or DOCX';
          require __DIR__ . '/../partials/smart_attachment.php';
        ?>
        <?php if(isset($errors['template_file'])): ?><div class="invalid-feedback"><?= e($errors['template_file']) ?></div><?php endif; ?>
        <?php if(!empty($d['file_path'])): ?><div class="form-text">Current file: <a href="<?= e(fileUrl($d['file_path'])) ?>" target="_blank"><?= e(basename($d['file_path'])) ?></a></div><?php endif; ?>
        <div class="form-text">PDF or DOCX only — issued blank copies download this file with a stamped filename.</div>
    </div>
    <div class="col-12">
        <label class="form-label">Structured fields JSON (optional)</label>
        <textarea name="template_fields_json" rows="4" class="form-control font-monospace <?= isset($errors['template_fields_json'])?'is-invalid':'' ?>" placeholder='{"fields":[{"key":"seal_ok","label":"Seal intact","type":"checkbox"}]}'><?= e($d['template_fields_json'] ?? '') ?></textarea>
        <?php if(isset($errors['template_fields_json'])): ?><div class="invalid-feedback"><?= e($errors['template_fields_json']) ?></div><?php endif; ?>
        <div class="form-text">Future tick-box forms schema. Leave blank if using PDF/DOCX only.</div>
    </div>
    <div class="col-12">
        <label class="form-label">Notes / Usage Instructions</label>
        <textarea name="notes" rows="4" class="form-control" placeholder="When to use this form, who owns it, and any GDP record-retention notes."><?= e($d['notes'] ?? '') ?></textarea>
    </div>
</div>
