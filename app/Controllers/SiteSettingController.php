<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\SiteSetting;

/**
 * SiteSettingController - admin-only module for managing global site
 * branding/contact/footer settings (site name, logo, tagline, website,
 * contact details, social links, footer/copyright text).
 *
 * Settings are read by App\Views\layout\header.php / footer.php on
 * every request (see SiteSettings::forLayout() helper below) so the
 * whole app reflects changes immediately after saving.
 */
class SiteSettingController extends Controller
{
    protected string $pageTitle = 'Site Settings';

    private const UPLOAD_DIR = 'img/site';
    private const MAX_UPLOAD_BYTES = 2 * 1024 * 1024; // 2MB
    private const ALLOWED_MIME = [
        'image/png'  => 'png',
        'image/jpeg' => 'jpg',
        'image/svg+xml' => 'svg',
        'image/webp' => 'webp',
        'image/x-icon' => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
    ];

    public function indexAction(): void
    {
        // Global site branding/contact/footer config is admin-only,
        // same access model as Users/Permissions (App\Controllers\
        // UserController, PermissionController) rather than the
        // per-user permissions-table pattern used by regular business
        // modules — this affects every visitor's page, not just the
        // current user's own workspace.
        $this->requireRole('admin');

        $model = new SiteSetting();
        $settings = $model->get();
        $errors = [];
        $d = $settings;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (SiteSetting::FIELDS as $f) {
                if (in_array($f, ['logo_path', 'favicon_path'], true)) {
                    continue; // handled via file upload below
                }
                $d[$f] = trim($_POST[$f] ?? '');
            }

            if ($d['site_name'] === '') {
                $errors['site_name'] = 'Site name is required.';
            }
            foreach (['website_url', 'facebook_url', 'twitter_url', 'linkedin_url', 'instagram_url'] as $urlField) {
                if ($d[$urlField] !== '' && !filter_var($d[$urlField], FILTER_VALIDATE_URL)) {
                    $errors[$urlField] = 'Please enter a valid URL.';
                }
            }
            if ($d['contact_email'] !== '' && !filter_var($d['contact_email'], FILTER_VALIDATE_EMAIL)) {
                $errors['contact_email'] = 'Please enter a valid email address.';
            }

            // Logo upload (optional)
            if (!empty($_FILES['logo']['name'])) {
                $path = $this->handleUpload('logo', $settings['logo_path'] ?? null, $errors);
                if ($path !== null) {
                    $d['logo_path'] = $path;
                }
            } elseif (!empty($_POST['remove_logo'])) {
                $this->deleteUploadedFile($settings['logo_path'] ?? null);
                $d['logo_path'] = null;
            }

            // Favicon upload (optional)
            if (!empty($_FILES['favicon']['name'])) {
                $path = $this->handleUpload('favicon', $settings['favicon_path'] ?? null, $errors);
                if ($path !== null) {
                    $d['favicon_path'] = $path;
                }
            } elseif (!empty($_POST['remove_favicon'])) {
                $this->deleteUploadedFile($settings['favicon_path'] ?? null);
                $d['favicon_path'] = null;
            }

            if (empty($errors)) {
                $model->save($d);
                $this->logActivity('UPDATE', 'Site Settings', 'Updated site settings (name, branding, contact, footer)', [
                    'severity' => 'info',
                ]);
                Session::flash('flash_success', 'Site settings saved.');
                $this->redirect('site_settings');
            }
        }

        $this->render('site_settings/index', [
            'pageTitle'  => $this->pageTitle,
            'breadcrumb' => [['label' => 'Admin'], ['label' => 'Site Settings']],
            'errors'     => $errors,
            'd'          => $d,
        ]);
    }

    /**
     * Validate + store an uploaded logo/favicon file under
     * assets/img/site/, deleting any previous file for that field.
     * Returns the new relative path (for the *_path column) on
     * success, or null on validation failure (adds to $errors by ref).
     */
    private function handleUpload(string $field, ?string $oldPath, array &$errors): ?string
    {
        $file = $_FILES[$field];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[$field] = 'Upload failed. Please try again.';
            return null;
        }
        if ($file['size'] > self::MAX_UPLOAD_BYTES) {
            $errors[$field] = 'File is too large (max 2MB).';
            return null;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        if (!isset(self::ALLOWED_MIME[$mime])) {
            $errors[$field] = 'Unsupported file type. Please upload a PNG, JPG, WEBP, SVG or ICO image.';
            return null;
        }

        $ext     = self::ALLOWED_MIME[$mime];
        $destDir = dirname(dirname(__DIR__)) . '/assets/' . self::UPLOAD_DIR;
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $filename = $field . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $destPath = $destDir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            $errors[$field] = 'Could not save the uploaded file.';
            return null;
        }

        $this->deleteUploadedFile($oldPath);

        return self::UPLOAD_DIR . '/' . $filename;
    }

    private function deleteUploadedFile(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }
        $full = dirname(dirname(__DIR__)) . '/assets/' . $relativePath;
        if (is_file($full)) {
            @unlink($full);
        }
    }
}
