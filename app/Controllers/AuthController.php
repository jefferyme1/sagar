<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\User;
use App\Services\MfaService;

class AuthController extends Controller
{
    public function loginAction(): void
    {
        if (Session::has('user_id') && !Session::has('mfa_pending_user_id')) {
            $this->redirect('dashboard');
        }

        $error = '';
        $userModel = new User();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!hash_equals($this->csrfToken(), (string)$token)) {
                $error = 'Invalid request token. Please try again.';
            } else {
            $email    = trim($_POST['email']    ?? '');
            $password = trim($_POST['password'] ?? '');
            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');

            if (empty($email) || empty($password)) {
                $error = 'Please enter your email address and password.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } else {
                $blocked = \App\Services\LoginThrottleService::assertAllowed($email, $ip);
                if ($blocked !== null) {
                    $error = $blocked;
                } else {
                $user = $userModel->findByEmailActive($email);

                if ($user && password_verify($password, $user['password'])) {
                    \App\Services\LoginThrottleService::clear($email, $ip);
                    if (false) {
                        // MFA challenge and forced enrolment intentionally disabled
                        // for this deployment (per client request). Users sign in
                        // directly to the dashboard.
                        if (MfaService::userRequiresMfa($user) && MfaService::userHasMfa($user)) {
                            Session::regenerate();
                            Session::set('mfa_pending_user_id', (int)$user['id']);
                            Session::set('mfa_pending_email', (string)$user['email']);
                            Session::set('_last_activity_at', time());
                            $this->redirect('mfa_challenge');
                        }
                        if (MfaService::userRequiresMfa($user) && !MfaService::userHasMfa($user)) {
                            // Forced role without enrollment — complete password login then force enroll.
                            $this->completeLogin($user, true);
                        }
                    }
                    $this->completeLogin($user, false);
                } else {
                    \App\Services\LoginThrottleService::recordFailure($email, $ip);
                    $error = 'Invalid email address or password. Please try again.';
                    sleep(1);
                }
                }
            }
            }
        }

        $this->renderBare('auth/login', ['error' => $error, 'csrfToken' => $this->csrfToken()]);
    }

    public function mfaChallengeAction(): void
    {
        $pendingId = (int)Session::get('mfa_pending_user_id', 0);
        if ($pendingId <= 0) {
            $this->redirect('login');
        }
        if (Session::has('user_id')) {
            $this->redirect('dashboard');
        }

        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!hash_equals($this->csrfToken(), (string)$token)) {
                $error = 'Invalid request token. Please try again.';
            } else {
                $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
                $key = 'mfa:' . $pendingId;
                $blocked = \App\Services\LoginThrottleService::assertAllowed($key, $ip);
                if ($blocked !== null) {
                    $error = $blocked;
                } else {
                    $userModel = new User();
                    $user = $userModel->find($pendingId);
                    $code = (string)($_POST['mfa_code'] ?? '');
                    if (!$user || empty($user['mfa_secret']) || !MfaService::verifyCode((string)$user['mfa_secret'], $code)) {
                        \App\Services\LoginThrottleService::recordFailure($key, $ip);
                        $error = 'Invalid authenticator code.';
                        sleep(1);
                    } else {
                        \App\Services\LoginThrottleService::clear($key, $ip);
                        Session::remove('mfa_pending_user_id');
                        Session::remove('mfa_pending_email');
                        MfaService::markStepUp();
                        $this->completeLogin($user, false);
                    }
                }
            }
        }

        $this->renderBare('auth/mfa_challenge', [
            'error' => $error,
            'csrfToken' => $this->csrfToken(),
            'email' => (string)Session::get('mfa_pending_email', ''),
        ]);
    }

    /** @param array<string,mixed> $user */
    private function completeLogin(array $user, bool $forceMfaEnroll): void
    {
        Session::regenerate();
        Session::set('user_id', $user['id']);
        Session::set('user_name', $user['name']);
        Session::set('user_email', $user['email']);
        Session::set('user_role', $user['role']);
        Session::set('_last_activity_at', time());
        Session::set('_session_started_at', time());
        // Forced password change & MFA enrolment are disabled for this deployment.
        // Session flags are still cleared so nothing downstream redirects.
        Session::set('must_change_password', 0);
        Session::set('must_enroll_mfa', 0);
        \App\Helpers\Auth::refreshSiteSession((int)$user['id']);
        $this->csrfToken();
        $this->logActivity('LOGIN', 'Auth', 'User logged in successfully', ['severity' => 'info']);
        $this->redirect('dashboard');
    }

    public function logoutAction(): void
    {
        if (Session::has('user_id')) {
            $this->logActivity('LOGOUT', 'Auth', 'User logged out', ['severity' => 'info']);
        }
        Session::destroy();
        $this->redirect('login');
    }

    /** Switch focused / primary site (must be an assigned site for non-admins). */
    public function switchSiteAction(): void
    {
        $this->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('dashboard');
        }
        $this->verifyCsrf();
        $siteId = (int)($_POST['site_id'] ?? 0);
        if (\App\Helpers\Auth::switchPrimarySite($siteId)) {
            Session::flash('flash_success', 'Active site updated.');
        } else {
            Session::flash('flash_error', 'You are not assigned to that site.');
        }
        $back = $this->normalizeReturnPath(trim((string)($_POST['return_to'] ?? '')));
        if ($back !== null) {
            header('Location: ' . \App\Core\Url::base() . $back);
            exit;
        }
        $this->redirect('dashboard');
    }

    /**
     * App-relative path only. Strips Url::base() if the client double-sent it,
     * and drops site_id from the query so lists re-default to the new primary site.
     */
    private function normalizeReturnPath(string $back): ?string
    {
        if ($back === '' || !str_starts_with($back, '/') || str_starts_with($back, '//') || str_contains($back, '://')) {
            return null;
        }
        $base = \App\Core\Url::base();
        if ($base !== '') {
            if ($back === $base) {
                $back = '/';
            } elseif (str_starts_with($back, $base . '/')) {
                $back = substr($back, strlen($base)) ?: '/';
            }
        }
        $parts = parse_url($back);
        if ($parts === false) {
            return null;
        }
        $path = $parts['path'] ?? '/';
        if ($path === '') {
            $path = '/';
        }
        $query = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $query);
            unset($query['site_id']); // re-default list filters to new sidebar site
        }
        if ($query === []) {
            return $path;
        }
        return $path . '?' . http_build_query($query);
    }
}
