<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Models\SystemSetting;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Settings
 *
 * Owner-only professional settings module: General, License, Security,
 * Backup and Notification settings, all stored in the additive
 * system_settings key/value table.
 */
class Settings extends Owner_Controller
{
    protected SystemSetting $settingModel;
    protected Audit $audit;

    /** Every recognised setting key, grouped, with a sane default. */
    private array $schema = [
        'general' => [
            'system_name'      => 'OpenSourcePOS',
            'company_name'     => '',
            'theme'            => 'light',
            'language'         => 'en',
            'timezone'         => 'UTC',
            'maintenance_mode' => '0',
        ],
        'license' => [
            'default_max_devices'   => '1',
            'expiry_warning_days'   => '7',
        ],
        'security' => [
            'session_timeout_minutes' => '30',
            'password_min_length'     => '8',
            'max_login_attempts'      => '5',
            'lockout_minutes'         => '15',
        ],
        'backup' => [
            'auto_backup_enabled'  => '0',
            'auto_backup_interval_days' => '7',
        ],
        'notifications' => [
            'notify_expiry_email'   => '1',
            'notify_device_changes' => '1',
        ],
    ];

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->settingModel = model(SystemSetting::class);
        $this->audit = new Audit();
    }

    public function getIndex(): string
    {
        $values = [];

        foreach ($this->schema as $group => $keys) {
            foreach ($keys as $key => $default) {
                $values[$key] = $this->settingModel->get_value($key, $default);
            }
        }

        return view('licensing/settings', ['schema' => $this->schema, 'values' => $values]);
    }

    public function postSave(): ResponseInterface
    {
        foreach ($this->schema as $group => $keys) {
            foreach (array_keys($keys) as $key) {
                $posted = $this->request->getPost($key);

                if ($posted !== null) {
                    $this->settingModel->set_value($key, $posted, $group);
                }
            }
        }

        $this->audit->log($this->owner->person_id, 'settings_updated', 'settings', null, null);

        return redirect()->to(site_url('licensing/settings'))->with('message', lang('License.status_updated'));
    }
}
