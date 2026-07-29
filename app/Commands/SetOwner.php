<?php

namespace App\Commands;

use App\Models\Employee;
use App\Models\OwnerSetting;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Provisions (or re-points) the single Owner account.
 *
 * Usage:
 *   php spark license:set-owner <person_id>
 *
 * This is intentionally a CLI-only operation: the licensing spec
 * requires that no new Owner can ever be created from inside the
 * running application.
 */
class SetOwner extends BaseCommand
{
    protected $group = 'License';
    protected $name = 'license:set-owner';
    protected $description = 'Designates an existing employee (by person_id) as the Owner account.';
    protected $usage = 'license:set-owner <person_id>';

    public function run(array $params)
    {
        $personId = (int) ($params[0] ?? 0);

        if ($personId <= 0) {
            CLI::error('Usage: php spark license:set-owner <person_id>');

            return;
        }

        $employeeModel = model(Employee::class);

        if (!$employeeModel->exists($personId)) {
            CLI::error("No employee found with person_id={$personId}.");

            return;
        }

        $ownerSettingModel = model(OwnerSetting::class);
        $existing = $ownerSettingModel->get_owner();

        $data = [
            'person_id'            => $personId,
            'owner_secret'         => bin2hex(random_bytes(32)),
            'default_max_devices'  => 1,
        ];

        if ($existing === null) {
            $ownerSettingModel->insert($data);
            CLI::write("Owner set to person_id={$personId}.", 'green');
        } else {
            unset($data['owner_secret']); // keep the existing signing secret
            $ownerSettingModel->update($existing->owner_setting_id, $data);
            CLI::write("Owner re-pointed to person_id={$personId}.", 'green');
        }
    }
}
