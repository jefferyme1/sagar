<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — AARJAY GDP Portal</title>
  <link rel="icon" type="image/svg+xml" href="<?= \App\Core\Url::base() ?>/assets/img/favicon.svg">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; }
    :root {
      --primary:      #1E3A5F;
      --primary-dark: #0F2340;
      --primary-light:#2E5FA0;
      --accent:       #00C896;
      --accent-dark:  #00A87E;
      --surface:      #F8FAFC;
      --border:       #E8ECF0;
    }

    body {
      min-height: 100vh;
      margin: 0;
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      -webkit-font-smoothing: antialiased;
      overflow-x: hidden;
      background: var(--primary-dark);
    }

    /* ===== SPLIT LAYOUT ===== */
    .login-wrapper {
      display: flex;
      min-height: 100vh;
    }

    /* LEFT PANEL */
    .login-left {
      flex: 0 0 60%;
      background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 60%, var(--primary-light) 100%);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 60px 56px;
      position: relative;
      overflow: hidden;
    }

    /* Decorative circles */
    .login-left::before {
      content: '';
      position: absolute;
      width: 500px;
      height: 500px;
      border-radius: 50%;
      background: rgba(0,200,150,0.05);
      top: -150px;
      right: -150px;
    }
    .login-left::after {
      content: '';
      position: absolute;
      width: 300px;
      height: 300px;
      border-radius: 50%;
      background: rgba(255,255,255,0.03);
      bottom: -80px;
      left: -80px;
    }

    .left-content {
      position: relative;
      z-index: 1;
      max-width: 520px;
      animation: fadeInLeft 0.6s ease both;
    }

    .left-tagline {
      font-size: 2.15rem;
      font-weight: 800;
      color: #fff;
      line-height: 1.25;
      letter-spacing: -0.5px;
      margin-bottom: 14px;
    }

    .left-tagline span { color: var(--accent); }

    .left-sub {
      font-size: 1rem;
      color: rgba(255,255,255,0.65);
      margin-bottom: 40px;
      font-weight: 400;
    }

    .feature-list {
      list-style: none;
      padding: 0;
      margin: 0 0 48px;
    }
    .feature-list li {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      color: rgba(255,255,255,0.82);
      font-size: 0.92rem;
      margin-bottom: 14px;
      line-height: 1.5;
    }
    .feature-list li .check {
      width: 22px;
      height: 22px;
      border-radius: 50%;
      background: rgba(0,200,150,0.18);
      border: 1.5px solid var(--accent);
      color: var(--accent);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.75rem;
      flex-shrink: 0;
      margin-top: 1px;
    }

    /* Inline SVG illustration area */
    .left-illustration {
      margin-bottom: 44px;
      display: flex;
      justify-content: center;
    }

    .left-illustration svg {
      width: 220px;
      height: 180px;
      opacity: 0.88;
    }

    .compliance-badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: rgba(255,255,255,0.08);
      border: 1px solid rgba(255,255,255,0.15);
      border-radius: 20px;
      padding: 8px 16px;
      color: rgba(255,255,255,0.7);
      font-size: 0.78rem;
      font-weight: 500;
    }
    .compliance-badge i { color: var(--accent); font-size: 0.9rem; }

    /* RIGHT PANEL */
    .login-right {
      flex: 0 0 40%;
      background: var(--surface);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 40px 28px;
    }

    .login-card {
      width: 100%;
      max-width: 400px;
      animation: fadeInRight 0.55s ease 0.1s both;
    }

    .login-logo {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 32px;
    }

    .login-logo-icon {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      background: linear-gradient(135deg, var(--primary), var(--primary-light));
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .login-logo-text .name {
      font-size: 1.1rem;
      font-weight: 700;
      color: var(--primary);
      display: block;
    }
    .login-logo-text .sub {
      font-size: 0.7rem;
      color: #8B949E;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      display: block;
      margin-top: 1px;
    }

    .login-heading {
      font-size: 1.55rem;
      font-weight: 800;
      color: var(--primary);
      letter-spacing: -0.4px;
      margin-bottom: 4px;
    }

    .login-subheading {
      font-size: 0.88rem;
      color: #6B7A8D;
      margin-bottom: 28px;
    }

    /* Form styles */
    .form-floating > .form-control {
      border-color: var(--border);
      border-radius: 10px;
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      font-size: 0.9rem;
      background: #fff;
    }
    .form-floating > .form-control:focus {
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(0,200,150,0.15);
    }
    .form-floating > label {
      color: #8B949E;
      font-size: 0.88rem;
    }

    .form-floating.input-with-icon {
      position: relative;
    }
    .form-floating.input-with-icon .input-icon {
      position: absolute;
      right: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: #8B949E;
      z-index: 5;
      cursor: pointer;
      font-size: 1rem;
      background: none;
      border: none;
      padding: 4px;
    }
    .form-floating.input-with-icon .form-control {
      padding-right: 46px;
    }

    .btn-login {
      background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
      color: #fff;
      border: none;
      border-radius: 10px;
      padding: 13px;
      font-size: 0.95rem;
      font-weight: 600;
      width: 100%;
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      transition: all 0.2s ease;
      box-shadow: 0 4px 16px rgba(30,58,95,0.3);
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }
    .btn-login:hover {
      background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
      transform: translateY(-1px);
      box-shadow: 0 6px 20px rgba(30,58,95,0.4);
    }
    .btn-login:active { transform: translateY(0); }

    .login-footer-text {
      font-size: 0.78rem;
      color: #9BA8B5;
      text-align: center;
      margin-top: 28px;
    }
    .login-footer-text a { color: #6B7A8D; }
    .login-footer-text a:hover { color: var(--accent); }

    .error-alert {
      background: #FDECEA;
      border: 1px solid #F5C6CB;
      border-radius: 10px;
      padding: 12px 16px;
      font-size: 0.86rem;
      color: #721C24;
      display: flex;
      align-items: flex-start;
      gap: 10px;
      margin-bottom: 20px;
      animation: fadeIn 0.3s ease;
    }
    .error-alert i { font-size: 1rem; flex-shrink: 0; margin-top: 1px; }

    /* MOBILE */
    @media (max-width: 767.98px) {
      .login-left  { display: none; }
      .login-right { flex: 1; padding: 32px 20px; background: #fff; }
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(12px); }
      to   { opacity: 1; transform: translateY(0); }
    }
    @keyframes fadeInLeft {
      from { opacity: 0; transform: translateX(-24px); }
      to   { opacity: 1; transform: translateX(0); }
    }
    @keyframes fadeInRight {
      from { opacity: 0; transform: translateX(20px); }
      to   { opacity: 1; transform: translateX(0); }
    }
  </style>
</head>
<body>

<div class="login-wrapper">

  <!-- ===== LEFT PANEL ===== -->
  <div class="login-left">
    <div class="left-content">

      <!-- Pharmacy SVG Illustration -->
      <div class="left-illustration">
        <svg viewBox="0 0 220 180" fill="none" xmlns="http://www.w3.org/2000/svg">
          <!-- Background circle -->
          <circle cx="110" cy="90" r="85" fill="rgba(0,200,150,0.06)" stroke="rgba(0,200,150,0.15)" stroke-width="1"/>
          <!-- Large pill capsule -->
          <rect x="50" y="60" width="120" height="50" rx="25" fill="rgba(255,255,255,0.08)" stroke="rgba(0,200,150,0.4)" stroke-width="1.5"/>
          <rect x="50" y="60" width="60" height="50" rx="25" fill="rgba(0,200,150,0.15)"/>
          <line x1="110" y1="62" x2="110" y2="108" stroke="rgba(0,200,150,0.5)" stroke-width="1.5"/>
          <!-- Plus cross center -->
          <path d="M110 76v28M96 90h28" stroke="#00C896" stroke-width="2.5" stroke-linecap="round"/>
          <!-- Small molecules -->
          <circle cx="42" cy="42" r="6" fill="rgba(0,200,150,0.25)" stroke="rgba(0,200,150,0.5)" stroke-width="1"/>
          <circle cx="42" cy="42" r="2.5" fill="#00C896"/>
          <circle cx="178" cy="44" r="5" fill="rgba(46,95,160,0.3)" stroke="rgba(46,95,160,0.5)" stroke-width="1"/>
          <circle cx="178" cy="44" r="2" fill="#2E5FA0"/>
          <circle cx="170" cy="135" r="4" fill="rgba(0,200,150,0.2)" stroke="rgba(0,200,150,0.4)" stroke-width="1"/>
          <circle cx="48" cy="125" r="3.5" fill="rgba(255,255,255,0.15)" stroke="rgba(255,255,255,0.3)" stroke-width="1"/>
          <!-- Molecule bonds -->
          <line x1="42" y1="48" x2="55" y2="62" stroke="rgba(0,200,150,0.25)" stroke-width="1"/>
          <line x1="178" y1="49" x2="172" y2="62" stroke="rgba(46,95,160,0.25)" stroke-width="1"/>
          <!-- Compliance shield (bottom) -->
          <path d="M105 130 L110 125 L115 130 L115 142 Q110 146 105 142 Z" fill="rgba(0,200,150,0.15)" stroke="rgba(0,200,150,0.5)" stroke-width="1.5"/>
          <path d="M107.5 136 L109.5 138 L113 133" stroke="#00C896" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
      </div>

      <div class="left-tagline">AARJAY <span>GDP</span><br>Portal</div>
      <p class="left-sub">Streamline your GDP-compliant supplier relationships,<br>invoicing, and regulatory compliance.</p>

      <ul class="feature-list">
        <li>
          <span class="check"><i class="bi bi-check"></i></span>
          <span>MHRA &amp; GDP-compliant supplier onboarding with full audit trail</span>
        </li>
        <li>
          <span class="check"><i class="bi bi-check"></i></span>
          <span>Automated WDA(H) licence expiry tracking and alerts</span>
        </li>
        <li>
          <span class="check"><i class="bi bi-check"></i></span>
          <span>Role-based access control with activity logging</span>
        </li>
        <li>
          <span class="check"><i class="bi bi-check"></i></span>
          <span>Intelligent invoicing with VAT calculation and status tracking</span>
        </li>
      </ul>

      <div class="compliance-badge">
        <i class="bi bi-shield-check"></i>
        Regulated under UK GDP / MHRA Guidelines
      </div>

    </div>
  </div>

  <!-- ===== RIGHT PANEL ===== -->
  <div class="login-right">
    <div class="login-card">

      <!-- Logo -->
      <div class="login-logo">
        <div class="login-logo-icon">
          <svg width="26" height="26" viewBox="0 0 28 28" fill="none">
            <path d="M14 4v20M4 14h20" stroke="white" stroke-width="3" stroke-linecap="round"/>
          </svg>
        </div>
        <div class="login-logo-text">
          <span class="name">AARJAY GDP Portal</span>
          <span class="sub">Secure Portal</span>
        </div>
      </div>

      <h1 class="login-heading">Welcome back</h1>
      <p class="login-subheading">Sign in to AARJAY GDP Portal</p>

      <!-- Error alert -->
      <?php if ($error): ?>
      <div class="error-alert" role="alert">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <div><?= e($error) ?></div>
      </div>
      <?php endif; ?>

      <?php flash('flash_success'); ?>

      <form method="POST" action="<?= \App\Core\Url::base() ?>/login" novalidate id="loginForm">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
        <!-- Email -->
        <div class="form-floating mb-3">
          <input type="email" class="form-control <?= $error ? 'is-invalid' : '' ?>"
                 id="loginEmail" name="email"
                 value="<?= e($_POST['email'] ?? '') ?>"
                 placeholder="Email address"
                 autocomplete="email" required autofocus>
          <label for="loginEmail"><i class="bi bi-envelope me-2 text-muted"></i>Email Address</label>
        </div>

        <!-- Password with show/hide -->
        <div class="form-floating input-with-icon mb-3">
          <input type="password" class="form-control <?= $error ? 'is-invalid' : '' ?>"
                 id="loginPassword" name="password"
                 placeholder="Password"
                 autocomplete="current-password" required>
          <label for="loginPassword"><i class="bi bi-lock me-2 text-muted"></i>Password</label>
          <button aria-label="Show hide password" type="button" class="input-icon" id="pwdToggle" title="Show/hide password" tabindex="-1">
            <i class="bi bi-eye" id="pwdToggleIcon"></i>
          </button>
        </div>

        <?php
        $loginSettings = getSiteSettings();
        $loginContactEmail = $loginSettings['contact_email'] ?? '';
        $loginHelpNote = $loginSettings['support_hours'] ?? '';
        $loginSiteName = $loginSettings['site_name'] ?? 'GDP Portal';
        ?>
        <div class="mb-4" style="font-size:0.83rem;color:#5A6A7A;margin:0">
          Forgot your password?
          <?php if ($loginContactEmail): ?>
          <a href="mailto:<?= e($loginContactEmail) ?>?subject=<?= rawurlencode('Password reset request — ' . $loginSiteName) ?>" class="text-decoration-underline">
            Contact your administrator
          </a>
          <?php if ($loginHelpNote): ?><span style="display:block;font-size:0.76rem;margin-top:2px;"><?= e($loginHelpNote) ?></span><?php endif; ?>
          <?php else: ?>
          Contact your administrator.
          <?php endif; ?>
        </div>

        <!-- Submit -->
        <button type="submit" class="btn-login" id="loginBtn">
          <i class="bi bi-box-arrow-in-right"></i>
          Sign In
        </button>
      </form>

      <div class="login-footer-text mt-4">
        <i class="bi bi-shield-lock-fill me-1" style="color:#9BA8B5"></i>
        Encrypted &amp; secure — authorised personnel only
        <br><br>
        &copy; 2026 AARJAY GDP Portal &nbsp;|&nbsp;
        <a href="#">GDP/MHRA Compliant</a>
      </div>

    </div>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Password show/hide
document.getElementById('pwdToggle').addEventListener('click', function () {
  var inp  = document.getElementById('loginPassword');
  var icon = document.getElementById('pwdToggleIcon');
  if (inp.type === 'password') {
    inp.type = 'text';
    icon.className = 'bi bi-eye-slash';
  } else {
    inp.type = 'password';
    icon.className = 'bi bi-eye';
  }
});

// Button loading state on submit
document.getElementById('loginForm').addEventListener('submit', function () {
  var btn = document.getElementById('loginBtn');
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span> Signing in…';
  btn.disabled = true;
  // Re-enable after 5s in case of server error
  setTimeout(function () { btn.disabled = false; btn.innerHTML = '<i class="bi bi-box-arrow-in-right"></i> Sign In'; }, 5000);
});
</script>
</body>
</html>
