<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\Employee;
use App\Models\License;
use App\Models\LicenseDevice;
use App\Models\OwnerSetting;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Api\Dashboard
 *
 * Read-only owner statistics for a future Android/Windows Owner app -
 * mirrors what Licensing::getIndex shows in the web UI.
 */
class Dashboard extends BaseController
{
    public function getStats(): ResponseInterface
    {
        $employee = model(Employee::class);

        if (!$employee->is_logged_in()) {
            return $this->response->setStatusCode(401)->setJSON(['success' => false, 'error' => 'not_authenticated']);
        }

        $personId = (int) $employee->get_logged_in_employee_info()->person_id;
        $ownerSetting = model(OwnerSetting::class);

        if (!$ownerSetting->is_owner($personId)) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'error' => 'owner_only']);
        }

        $licenseModel = model(License::class);
        $deviceModel = model(LicenseDevice::class);

        return $this->response->setJSON([
            'success' => true,
            'stats'   => [
                'total_users'      => $licenseModel->total_users(),
                'active_licenses'  => $licenseModel->count_by_status(License::STATUS_ACTIVE),
                'expired_licenses' => $licenseModel->count_by_status(License::STATUS_EXPIRED),
                'total_devices'    => $deviceModel->where('status', 'active')->countAllResults(),
            ],
        ]);
    }
}
