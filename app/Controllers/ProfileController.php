<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\User;

/**
 * ProfileController - "My Profile" self-service page for any logged-in
 * user (admin/manager/staff alike). Lets a user view their own account
 * details, update their name/email, and change their own password
 * (current password required). Distinct from UserController, which is
 * the admin-only user management CRUD for OTHER accounts.
 */
class ProfileController extends Controller
{
    public function indexAction(): void
    {
        $this->requireLogin();

        $userModel = new User();
        $id        = (int)Session::get('user_id');
        $user      = $userModel->find($id);

        if (!$user) {
            Session::flash('flash_error', 'Your account could not be found. Please log in again.');
            $this->redirect('logout');
        }

        $errors  = [];
        $section = '';

        $d = [
            'name'  => $user['name'],
            'email' => $user['email'],
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();
            $section = trim($_POST['section'] ?? '');

            // ---- Section 1: update name/email --------------------------
            if ($section === 'details') {
                $d['name']  = trim($_POST['name']  ?? '');
                $d['email'] = trim($_POST['email'] ?? '');

                if (empty($d['name']))  $errors['name']  = 'Full name is required.';
                if (empty($d['email'])) $errors['email'] = 'Email address is required.';
                elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
                    $errors['email'] = 'Please enter a valid email address.';
                }
                if (empty($errors['email']) && $userModel->emailExists($d['email'], $id)) {
                    $errors['email'] = 'This email address is already in use by another account.';
                }

                if (empty($errors)) {
                    $userModel->update($id, [
                        'name'  => $d['name'],
                        'email' => $d['email'],
                    ]);
                    Session::set('user_name', $d['name']);
                    Session::set('user_email', $d['email']);
                    $this->logActivity('UPDATE', 'Profile', 'Updated own profile details (name/email)');
                    Session::flash('flash_success', 'Your profile details have been updated.');
                    $this->redirect('profile');
                }

            // ---- Section 2: change password -----------------------------
            } elseif ($section === 'password') {
                $current = trim($_POST['current_password'] ?? '');
                $new     = trim($_POST['new_password']     ?? '');
                $confirm = trim($_POST['confirm_password']  ?? '');

                if (empty($current)) {
                    $errors['current_password'] = 'Please enter your current password.';
                } elseif (!$userModel->verifyPassword($id, $current)) {
                    $errors['current_password'] = 'Current password is incorrect.';
                }

                if (empty($new)) {
                    $errors['new_password'] = 'Please enter a new password.';
                } elseif (strlen($new) < 8) {
                    $errors['new_password'] = 'Password must be at least 8 characters.';
                } elseif (!preg_match('/[A-Z]/', $new)) {
                    $errors['new_password'] = 'Password must contain at least one uppercase letter.';
                } elseif (!preg_match('/[0-9]/', $new)) {
                    $errors['new_password'] = 'Password must contain at least one number.';
                }

                if (empty($errors['new_password']) && $new !== $confirm) {
                    $errors['confirm_password'] = 'Passwords do not match.';
                }

                if (empty($errors)) {
                    $userModel->update($id, [
                        'password' => password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]),
                        'must_change_password' => 0,
                    ]);
                    Session::set('must_change_password', 0);
                    $this->logActivity('UPDATE', 'Profile', 'Changed own account password', ['severity' => 'warning']);
                    Session::flash('flash_success', 'Your password has been changed successfully.');
                    $this->redirect('dashboard');
                }

            // ---- Section 3: MFA enroll / confirm -----------------------
            } elseif ($section === 'mfa_start') {
                $secret = \App\Services\MfaService::generateSecret();
                Session::set('_mfa_enroll_secret', $secret);
                Session::flash('flash_success', 'Scan the QR / secret below, then confirm with a code.');
                $this->redirect('profile');

            } elseif ($section === 'mfa_confirm') {
                $secret = (string)Session::get('_mfa_enroll_secret', '');
                $code = (string)($_POST['mfa_code'] ?? '');
                if ($secret === '' || !\App\Services\MfaService::verifyCode($secret, $code)) {
                    $errors['mfa_code'] = 'Invalid code — start enrollment again if needed.';
                } else {
                    $userModel->update($id, [
                        'mfa_enabled' => 1,
                        'mfa_secret' => $secret,
                        'mfa_enrolled_at' => date('Y-m-d H:i:s'),
                    ]);
                    Session::remove('_mfa_enroll_secret');
                    Session::set('must_enroll_mfa', 0);
                    \App\Services\MfaService::markStepUp();
                    $this->logActivity('UPDATE', 'Profile', 'Enrolled MFA authenticator', ['severity' => 'warning']);
                    Session::flash('flash_success', 'MFA enabled on your account.');
                    $this->redirect('profile');
                }

            } elseif ($section === 'mfa_disable') {
                $password = (string)($_POST['current_password'] ?? '');
                $code = (string)($_POST['mfa_code'] ?? '');
                if (!$userModel->verifyPassword($id, $password)) {
                    $errors['current_password'] = 'Current password is incorrect.';
                } elseif (!empty($user['mfa_secret']) && !\App\Services\MfaService::verifyCode((string)$user['mfa_secret'], $code)) {
                    $errors['mfa_code'] = 'Authenticator code is incorrect.';
                } else {
                    $userModel->update($id, [
                        'mfa_enabled' => 0,
                        'mfa_secret' => null,
                        'mfa_enrolled_at' => null,
                    ]);
                    $this->logActivity('UPDATE', 'Profile', 'Disabled MFA authenticator', ['severity' => 'warning']);
                    Session::flash('flash_success', 'MFA disabled.');
                    $this->redirect('profile');
                }

            } elseif ($section === 'delegate_grant') {
                $res = \App\Services\AuthorityDelegationService::grant(
                    (int)($_POST['delegate_user_id'] ?? 0),
                    trim((string)($_POST['ends_on'] ?? '')),
                    trim((string)($_POST['reason'] ?? '')),
                    30,
                    [
                        'signature_id' => $_POST['signature_id'] ?? '',
                        'signature_phrase' => $_POST['signature_phrase'] ?? '',
                        'esign_password' => $_POST['esign_password'] ?? '',
                        'mfa_code' => $_POST['mfa_code'] ?? null,
                    ]
                );
                if (!$res['ok']) {
                    $errors['delegate'] = $res['message'];
                } else {
                    Session::flash('flash_success', $res['message']);
                    $this->redirect('profile');
                }

            } elseif ($section === 'delegate_revoke') {
                $res = \App\Services\AuthorityDelegationService::revoke((int)($_POST['delegation_id'] ?? 0));
                if (!$res['ok']) {
                    $errors['delegate'] = $res['message'];
                } else {
                    Session::flash('flash_success', $res['message']);
                    $this->redirect('profile');
                }
            }
        }

        $recentActivity = $userModel->recentActivity($id, 10);
        $mfaEnrollSecret = (string)Session::get('_mfa_enroll_secret', '');
        $mfaUri = $mfaEnrollSecret !== ''
            ? \App\Services\MfaService::provisioningUri($mfaEnrollSecret, (string)$user['email'])
            : '';
        $delegations = [];
        $usersForDelegate = [];
        if (\App\Helpers\Auth::hasRpAuthority(true)) {
            \App\Services\AuthorityDelegationService::expireStale();
            try {
                $db = \App\Core\Database::connection();
                $delegations = $db->query(
                    "SELECT d.*, u.name AS delegate_name, u.email AS delegate_email
                     FROM authority_delegations d
                     JOIN users u ON u.id = d.delegate_user_id
                     WHERE d.delegator_user_id=" . (int)$id . " OR d.delegate_user_id=" . (int)$id . "
                     ORDER BY d.id DESC LIMIT 20"
                )->fetchAll();
                $usersForDelegate = $db->query(
                    "SELECT id, name, email, role FROM users WHERE id <> " . (int)$id . " ORDER BY name LIMIT 200"
                )->fetchAll();
            } catch (\Throwable $e) {
                $delegations = [];
            }
        }

        $this->render('profile/index', [
            'pageTitle'      => 'My Profile',
            'breadcrumb'     => [['label' => 'My Profile']],
            'user'           => $user,
            'd'              => $d,
            'errors'         => $errors,
            'section'        => $section,
            'recentActivity' => $recentActivity,
            'mfaEnrollSecret'=> $mfaEnrollSecret,
            'mfaUri'         => $mfaUri,
            'delegations'    => $delegations,
            'usersForDelegate' => $usersForDelegate,
            'esignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
            'esignSignatures' => \App\Services\EsignService::profilesForCurrentUser('approval'),
        ]);
    }
}
