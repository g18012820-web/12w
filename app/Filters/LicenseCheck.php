<?php

namespace App\Filters;

use App\Models\Employee;
use App\Models\License;
use App\Models\LicenseLog;
use App\Models\OwnerSetting;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * LicenseCheck filter
 *
 * Enforces the Owner License System on every request:
 *  - The Owner account itself is always exempt (it is never license-gated).
 *  - Any other logged-in person must have an ACTIVE license, or they are
 *    redirected to the activation screen and cannot reach the rest of
 *    the application, per the "Verify License" / "On expiry" requirements.
 *
 * This is purely additive: it is registered as a global filter and does
 * not modify Secure_Controller, Login, or any existing module.
 */
class LicenseCheck implements FilterInterface
{
    /** Routes that must remain reachable even without a valid license. */
    private array $exempt = [
        'login',
        'migrate',
        'license/activate',
        'license/status',
        'api/license/',
        'api/device/',
        'no_access',
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        $uri = ltrim($request->getUri()->getPath(), '/');

        foreach ($this->exempt as $prefix) {
            if ($uri === $prefix || str_starts_with($uri, $prefix)) {
                return;
            }
        }

        $employeeModel = model(Employee::class);

        if (!$employeeModel->is_logged_in()) {
            // Not authenticated yet - Login/auth flow handles this itself.
            return;
        }

        $info = $employeeModel->get_logged_in_employee_info();
        $personId = (int) $info->person_id;

        $ownerSettingModel = model(OwnerSetting::class);

        // The Owner account is exempt from licensing by definition.
        if ($ownerSettingModel->is_owner($personId)) {
            return;
        }

        $licenseModel = model(License::class);
        $license = $licenseModel->get_for_person($personId);

        if ($license === null || !$licenseModel->is_valid($license)) {
            $logModel = model(LicenseLog::class);
            $logModel->record($license->license_id ?? null, $personId, 'access_denied', 'Blocked request: license not active');

            return redirect()->to(site_url('license/activate'));
        }

        // Periodic re-verification: refresh last_verified_at at most once every 15 minutes.
        if ($license->last_verified_at === null || strtotime($license->last_verified_at) < time() - 900) {
            $licenseModel->update($license->license_id, ['last_verified_at' => date('Y-m-d H:i:s')]);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Nothing to do after the response is generated.
    }
}
