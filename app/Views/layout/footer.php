  </main><!-- /pharma-content -->

  <?php $siteSettings = getSiteSettings(); ?>
  <footer class="pharma-site-footer no-print">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div class="footer-text">
        <?php if (!empty($siteSettings['footer_text'])): ?>
        <span class="fw-semibold"><?= e($siteSettings['footer_text']) ?></span>
        <?php endif; ?>
      </div>
      <?php
        $socialLinks = array_filter([
            'facebook'  => ['url' => $siteSettings['facebook_url']  ?? null, 'icon' => 'bi-facebook'],
            'twitter'   => ['url' => $siteSettings['twitter_url']   ?? null, 'icon' => 'bi-twitter-x'],
            'linkedin'  => ['url' => $siteSettings['linkedin_url']  ?? null, 'icon' => 'bi-linkedin'],
            'instagram' => ['url' => $siteSettings['instagram_url'] ?? null, 'icon' => 'bi-instagram'],
        ], fn($s) => !empty($s['url']));
      ?>
      <?php if (!empty($socialLinks)): ?>
      <div class="footer-social d-flex gap-2">
        <?php foreach ($socialLinks as $key => $s): ?>
        <a href="<?= e($s['url']) ?>" target="_blank" rel="noopener" class="topbar-icon-btn" title="<?= e(ucfirst($key)) ?>">
          <i class="bi <?= e($s['icon']) ?>"></i>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
    <div class="footer-meta mt-1">
      <?= e($siteSettings['copyright_text'] ?? '') ?>
      <?php if (!empty($siteSettings['contact_email']) || !empty($siteSettings['contact_phone'])): ?>
      <span class="divider-dot"></span>
      <?php if (!empty($siteSettings['contact_email'])): ?>
      <a href="mailto:<?= e($siteSettings['contact_email']) ?>"><?= e($siteSettings['contact_email']) ?></a>
      <?php endif; ?>
      <?php if (!empty($siteSettings['contact_phone'])): ?>
      <span class="divider-dot"></span><?= e($siteSettings['contact_phone']) ?>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </footer>

</div><!-- /pharma-main -->

<?php include __DIR__ . '/../partials/line_items_templates.php'; ?>

<!-- ============================================================
     TOAST CONTAINER
     ============================================================ -->
<div class="toast-container position-fixed top-0 end-0 p-3" id="toastContainer" style="z-index:9999"></div>

<!-- ============================================================
     CONFIRM DELETE MODAL
     ============================================================ -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content rounded-4 border-0 shadow">
      <div class="modal-body text-center p-4">
        <div class="mb-3" style="font-size:2.5rem" aria-hidden="true" id="confirmModalIcon">🗑️</div>
        <h5 class="fw-bold mb-2" id="confirmModalTitle">Delete this record?</h5>
        <p class="text-muted mb-4" style="font-size:0.86rem" id="confirmModalText">This action cannot be undone.</p>
        <div class="d-flex gap-2 justify-content-center">
          <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">
            <i class="bi bi-x me-1"></i>Cancel
          </button>
          <button type="button" class="btn btn-danger rounded-3 px-4" id="confirmModalBtn">
            <i class="bi bi-trash me-1"></i>Delete
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Bootstrap 5.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- PharmaWholesale Premium JS -->
<script src="<?= \App\Core\Url::base() ?>/assets/js/pharma.js?v=<?= (int)@filemtime(dirname(__DIR__, 3) . '/assets/js/pharma.js') ?>"></script>

</body>
</html>
