<?php

namespace App\Filters;

use App\Models\Employee;
use App\Models\OwnerSetting;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * OwnerTwoFactor filter
 *
 * If the Owner has enabled optional TOTP 2FA, this forces a one-time
 * code verification once per session before any Owner-only page (or the
 * rest of the app) is reachable. Everyone else is unaffected.
 */
class OwnerTwoFactor implements FilterInterface
{
    private array $exempt = ['login', 'migrate', 'owner-2fa/verify', 'license/activate'];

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
            return;
        }

        $info = $employeeModel->get_logged_in_employee_info();
        $ownerSettingModel = model(OwnerSetting::class);

        if (!$ownerSettingModel->is_owner((int) $info->person_id)) {
            return;
        }

        if (!$ownerSettingModel->totp_is_enabled()) {
            return;
        }

        if (session()->get('owner_2fa_verified') === true) {
            return;
        }

        return redirect()->to(site_url('owner-2fa/verify'));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
