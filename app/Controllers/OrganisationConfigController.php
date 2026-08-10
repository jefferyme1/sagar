<?php
namespace App\Controllers;

use App\Core\Config;
use App\Core\Controller;
use App\Core\Session;
use App\Services\OrganisationConfig;

/**
 * Organisation identity settings — legal/trading names, portal title,
 * WDA number, locale, support contact. Admin or site_settings edit access.
 */
class OrganisationConfigController extends Controller
{
    protected string $pageTitle = 'Organisation Settings';

    public function indexAction(): void
    {
        $this->requireLogin();
        if ((string)Session::get('user_role') !== 'admin' && !$this->hasAccess('site_settings', 'edit')) {
            Session::flash('flash_error', 'You do not have permission to access organisation settings.');
            $this->redirect('dashboard');
        }

        $errors = [];
        $d = OrganisationConfig::organisation();
        $identity = OrganisationConfig::releaseIdentity();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrf();

            foreach (['legal_name', 'trading_name', 'portal_title', 'wda_number', 'support_email', 'timezone', 'currency', 'date_format'] as $f) {
                $d[$f] = trim($_POST[$f] ?? '');
            }

            if ($d['portal_title'] === '') {
                $errors['portal_title'] = 'Portal title is required.';
            }
            if ($d['support_email'] !== '' && !filter_var($d['support_email'], FILTER_VALIDATE_EMAIL)) {
                $errors['support_email'] = 'Please enter a valid support email address.';
            }
            if ($d['currency'] !== '' && !preg_match('/^[A-Z]{3}$/', strtoupper($d['currency']))) {
                $errors['currency'] = 'Currency must be a 3-letter ISO code (e.g. GBP).';
            }
            $d['currency'] = strtoupper($d['currency']);

            if (empty($errors)) {
                OrganisationConfig::saveOrganisation($d, (int)Session::get('user_id', 0));
                $orgLabel = $d['trading_name'] !== '' ? $d['trading_name'] : ($d['legal_name'] !== '' ? $d['legal_name'] : 'Unconfigured organisation');
                $env = (string)(Config::get('app.env') ?? 'local');
                OrganisationConfig::ensureInstallation($orgLabel, $env);
                $this->logActivity('UPDATE', 'Organisation Settings', 'Updated organisation identity and locale settings', [
                    'severity' => 'info',
                ]);
                Session::flash('flash_success', 'Organisation settings saved.');
                $this->redirect('organisation_config');
            }
        }

        $this->render('organisation_config/index', [
            'pageTitle'  => $this->pageTitle,
            'breadcrumb' => [['label' => 'Admin'], ['label' => 'Organisation Settings']],
            'errors'     => $errors,
            'd'          => $d,
            'identity'   => $identity,
        ]);
    }
}
