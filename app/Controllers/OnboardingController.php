<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Services\OrganisationConfig;

/**
 * Post-install commercial onboarding checklist (single-tenant).
 */
class OnboardingController extends Controller
{
    protected string $pageTitle = 'Onboarding';

    public function indexAction(): void
    {
        $this->requireLogin();
        if ((string)Session::get('user_role') !== 'admin') {
            Session::flash('flash_error', 'Only administrators can run onboarding.');
            $this->redirect('dashboard');
        }

        $org = OrganisationConfig::organisation();
        $identity = OrganisationConfig::releaseIdentity();
        $steps = [
            [
                'key' => 'organisation',
                'label' => 'Organisation identity',
                'done' => trim((string)($org['legal_name'] ?? '')) !== '' || trim((string)($org['trading_name'] ?? '')) !== '',
                'href' => 'organisation_config',
            ],
            [
                'key' => 'installation',
                'label' => 'Installation UUID issued',
                'done' => !empty($identity['installation_id']),
                'href' => 'organisation_config',
            ],
            [
                'key' => 'sites',
                'label' => 'At least one site profile',
                'done' => $this->countTable('site_profiles') > 0,
                'href' => 'company_sites',
            ],
            [
                'key' => 'users',
                'label' => 'RP / Deputy RP user present',
                'done' => $this->hasRpUser(),
                'href' => 'users',
            ],
            [
                'key' => 'mfa',
                'label' => 'Admin MFA enrolled (recommended)',
                'done' => $this->adminHasMfa(),
                'href' => 'profile',
            ],
        ];

        $this->render('onboarding/index', [
            'pageTitle' => $this->pageTitle,
            'breadcrumb' => [['label' => 'Onboarding']],
            'steps' => $steps,
            'identity' => $identity,
        ]);
    }

    private function countTable(string $table): int
    {
        try {
            return (int)\App\Core\Database::connection()->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function hasRpUser(): bool
    {
        try {
            $n = (int)\App\Core\Database::connection()->query(
                "SELECT COUNT(*) FROM users WHERE role IN ('rp','deputy_rp') AND COALESCE(status,'active')='active'"
            )->fetchColumn();
            return $n > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function adminHasMfa(): bool
    {
        try {
            $n = (int)\App\Core\Database::connection()->query(
                "SELECT COUNT(*) FROM users WHERE role='admin' AND COALESCE(mfa_enabled,0)=1"
            )->fetchColumn();
            return $n > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
