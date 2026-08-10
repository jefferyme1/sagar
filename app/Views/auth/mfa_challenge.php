<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MFA Challenge — AARJAY GDP Portal</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width:420px">
  <h1 class="h4 mb-3">Multi-factor authentication</h1>
  <p class="text-muted small">Enter the 6-digit code from your authenticator app<?= !empty($email) ? ' for <strong>' . e($email) . '</strong>' : '' ?>.</p>
  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
  <?php endif; ?>
  <form method="post" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
    <div class="mb-3">
      <label class="form-label">Authenticator code</label>
      <input type="text" name="mfa_code" class="form-control form-control-lg" inputmode="numeric" pattern="[0-9 ]{6,8}" maxlength="8" required autofocus>
    </div>
    <button type="submit" class="btn btn-primary w-100">Verify and continue</button>
    <a class="btn btn-link w-100 mt-2" href="<?= \App\Core\Url::to('logout') ?>">Cancel</a>
  </form>
</div>
</body>
</html>
