<?php

namespace App\Controllers;

use App\Libraries\Totp;
use App\Models\Employee;
use App\Models\OwnerSetting;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Owner_2fa
 *
 * Verification screen shown once per session to the Owner, only when
 * they have opted into TOTP 2FA from Licensing::getSecurity.
 */
class Owner_2fa extends BaseController
{
    public function getVerify(): string|ResponseInterface
    {
        $employee = model(Employee::class);

        if (!$employee->is_logged_in()) {
            return redirect()->to(site_url('login'));
        }

        return view('licensing/twofa_verify');
    }

    public function postVerify(): ResponseInterface
    {
        $employee = model(Employee::class);

        if (!$employee->is_logged_in()) {
            return redirect()->to(site_url('login'));
        }

        $info = $employee->get_logged_in_employee_info();
        $ownerSetting = model(OwnerSetting::class);
        $owner = $ownerSetting->get_owner();

        if ($owner === null || (int) $owner->person_id !== (int) $info->person_id) {
            return redirect()->to(site_url('login'));
        }

        $code = (string) $this->request->getPost('code');

        if (!Totp::verify($owner->totp_secret, $code)) {
            return redirect()->to(site_url('owner-2fa/verify'))->with('error', lang('License.invalid_2fa_code'));
        }

        session()->set('owner_2fa_verified', true);

        return redirect()->to(site_url('licensing'));
    }
}
