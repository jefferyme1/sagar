<?php
namespace App\Models;

use App\Core\Model;

/**
 * SiteSetting - single-row (id=1) site branding/contact/footer settings.
 * Mirrors the pattern used by App\Models\Notification::getSettings()/
 * saveSettings() (also a singleton settings row).
 */
class SiteSetting extends Model
{
    /** Column names writable via the admin settings form. */
    public const FIELDS = [
        'site_name', 'tagline', 'logo_path', 'favicon_path', 'website_url',
        'contact_email', 'contact_phone', 'contact_address', 'support_hours',
        'facebook_url', 'twitter_url', 'linkedin_url', 'instagram_url',
        'footer_text', 'copyright_text',
    ];

    /**
     * Fetch the single settings row, creating a default one on first use
     * so the app never breaks if the row is missing (e.g. legacy DB
     * that predates this module).
     */
    public function get(): array
    {
        $row = $this->db->query("SELECT * FROM site_settings WHERE id = 1")->fetch();
        if (!$row) {
            $this->db->exec(
                "INSERT INTO site_settings (id, site_name) VALUES (1, 'PharmaWholesale')"
            );
            $row = $this->db->query("SELECT * FROM site_settings WHERE id = 1")->fetch();
        }
        return $row;
    }

    public function save(array $d): void
    {
        $cols = [];
        $vals = [];
        foreach (self::FIELDS as $f) {
            $cols[] = "{$f} = ?";
            $vals[] = ($d[$f] ?? '') !== '' ? $d[$f] : null;
        }
        $stmt = $this->db->prepare("UPDATE site_settings SET " . implode(', ', $cols) . " WHERE id = 1");
        $stmt->execute($vals);
    }
}
