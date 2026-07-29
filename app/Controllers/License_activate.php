<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Models\ActivationCode;
use App\Models\Employee;
use App\Models\FailedLogin;
use App\Models\License;
use App\Models\LicenseLog;
use App\Models\Notification;
use App\Models\OwnerSetting;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * License_activate
 *
 * "Activate Software" screen shown on first run / whenever a user's
 * license is missing, expired, suspended, blocked or disabled. Reachable
 * even without a valid license (see App\Filters\LicenseCheck exemptions).
 */
class License_activate extends BaseController
{
    protected Employee $employee;
    protected License $licenseModel;
    protected ActivationCode $codeModel;
    protected LicenseLog $logModel;
    protected OwnerSetting $ownerSetting;
    protected FailedLogin $failedLoginModel;
    protected Notification $notificationModel;
    protected Audit $audit;

    /** Brute-force protection: max failed activation attempts per identifier before a temporary lockout. */
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES = 15;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->employee = model(Employee::class);
        $this->licenseModel = model(License::class);
        $this->codeModel = model(ActivationCode::class);
        $this->logModel = model(LicenseLog::class);
        $this->ownerSetting = model(OwnerSetting::class);
        $this->failedLoginModel = model(FailedLogin::class);
        $this->notificationModel = model(Notification::class);
        $this->audit = new Audit();
    }

    public function getIndex(): string
    {
        if (!$this->employee->is_logged_in()) {
            return redirect()->to(site_url('login'));
        }

        $info = $this->employee->get_logged_in_employee_info();

        if ($this->ownerSetting->is_owner((int) $info->person_id)) {
            return redirect()->to(site_url('home'));
        }

        $license = $this->licenseModel->get_for_person((int) $info->person_id);

        return view('license_activate', [
            'license' => $license,
            'status'  => $license !== null ? $this->licenseModel->resolve_status($license) : null,
        ]);
    }

    public function postActivate(): ResponseInterface
    {
        if (!$this->employee->is_logged_in()) {
            return redirect()->to(site_url('login'));
        }

        $info = $this->employee->get_logged_in_employee_info();
        $personId = (int) $info->person_id;
        $ip = $this->request->getIPAddress();

        if ($this->failedLoginModel->recent_failures((string) $personId, 'activation', self::LOCKOUT_MINUTES) >= self::MAX_ATTEMPTS) {
            return redirect()->to(site_url('license/activate'))->with('error', lang('License.too_many_attempts'));
        }

        $rules = ['activation_code' => 'required|min_length[8]'];

        if (!$this->validate($rules)) {
            return redirect()->to(site_url('license/activate'))->with('error', lang('License.invalid_code'));
        }

        $rawCode = trim((string) $this->request->getPost('activation_code'));
        $code = $this->codeModel->find_usable($rawCode);

        if ($code === null) {
            $this->logModel->record(null, $personId, 'failed_activation', "Invalid/expired code attempted: {$rawCode}");
            $this->failedLoginModel->record((string) $personId, 'activation', $ip);
            $this->audit->log($personId, 'failed_activation', 'licensing', null, $rawCode);

            return redirect()->to(site_url('license/activate'))->with('error', lang('License.invalid_code'));
        }

        $owner = $this->ownerSetting->get_owner();
        $secret = $this->ownerSetting->get_secret();

        $existing = $this->licenseModel->get_for_person($personId);
        $durationDays = $code->duration_days;
        $expiry = $durationDays > 0 ? date('Y-m-d H:i:s', time() + ($durationDays * 86400)) : null;

        $licenseData = [
            'person_id'          => $personId,
            'subscription_id'    => $code->subscription_id,
            'activation_code_id' => $code->activation_code_id,
            'status'             => License::STATUS_ACTIVE,
            'start_date'         => date('Y-m-d H:i:s'),
            'activated_at'       => date('Y-m-d H:i:s'),
            'expiry_date'        => $expiry,
            'max_devices'        => $code->max_devices,
            'last_verified_at'   => date('Y-m-d H:i:s'),
            'created_by_owner'   => $owner->person_id ?? null,
        ];

        if ($existing === null) {
            $licenseData['license_uuid'] = $this->generate_uuid_v4();
            $licenseId = $this->licenseModel->insert($licenseData);
        } else {
            $licenseId = $existing->license_id;
            $this->licenseModel->update($licenseId, $licenseData);
        }

        $license = $this->licenseModel->find($licenseId);
        $signature = $this->licenseModel->sign($licenseId, $license->license_uuid, $license->status, $license->expiry_date, $secret);
        $this->licenseModel->update($licenseId, ['signature' => $signature]);

        $this->codeModel->update($code->activation_code_id, ['use_count' => $code->use_count + 1]);

        $this->logModel->record($licenseId, $personId, 'activation', 'License activated with code ' . $code->code);
        $this->audit->log($personId, 'activation', 'licensing', null, $code->code);
        $this->notificationModel->push($personId, 'account_activated', lang('License.notify_account_activated'), '');

        return redirect()->to(site_url('home'))->with('message', lang('License.activated'));
    }

    /** Dependency-free RFC 4122 v4 UUID generator */
    private function generate_uuid_v4(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
