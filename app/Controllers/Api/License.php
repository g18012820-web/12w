<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\Audit;
use App\Models\ActivationCode;
use App\Models\Employee;
use App\Models\FailedLogin;
use App\Models\License as LicenseModel;
use App\Models\LicenseDevice;
use App\Models\LicenseLog;
use App\Models\Notification;
use App\Models\OwnerSetting;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Api\License
 *
 * Additive JSON API consumed by the Android app (and any other external
 * client) to activate, verify and renew a license, and to register /
 * remove devices, per the "API" section of the licensing spec.
 * None of the existing API surface is modified.
 *
 * Routes (registered in Config/Routes.php):
 *   POST /api/license/activate
 *   POST /api/license/verify
 *   POST /api/license/renew
 *   POST /api/device/register
 *   POST /api/device/remove
 *   GET  /api/subscription/status
 *   GET  /api/license/info
 */
class License extends BaseController
{
    protected Employee $employee;
    protected LicenseModel $licenseModel;
    protected ActivationCode $codeModel;
    protected LicenseDevice $deviceModel;
    protected LicenseLog $logModel;
    protected OwnerSetting $ownerSetting;
    protected FailedLogin $failedLoginModel;
    protected Notification $notificationModel;
    protected Audit $audit;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->employee = model(Employee::class);
        $this->licenseModel = model(LicenseModel::class);
        $this->codeModel = model(ActivationCode::class);
        $this->deviceModel = model(LicenseDevice::class);
        $this->logModel = model(LicenseLog::class);
        $this->ownerSetting = model(OwnerSetting::class);
        $this->failedLoginModel = model(FailedLogin::class);
        $this->notificationModel = model(Notification::class);
        $this->audit = new Audit();
    }

    /** Every endpoint here requires an authenticated session (same auth as the web app). */
    private function authedPersonId(): ?int
    {
        if (!$this->employee->is_logged_in()) {
            return null;
        }

        return (int) $this->employee->get_logged_in_employee_info()->person_id;
    }

    public function postActivate(): ResponseInterface
    {
        $personId = $this->authedPersonId();

        if ($personId === null) {
            return $this->response->setStatusCode(401)->setJSON(['success' => false, 'error' => 'not_authenticated']);
        }

        $rawCode = trim((string) $this->request->getJsonVar('activation_code'));

        if ($this->failedLoginModel->recent_failures((string) $personId, 'activation') >= 5) {
            return $this->response->setStatusCode(429)->setJSON(['success' => false, 'error' => 'too_many_attempts']);
        }

        $code = $this->codeModel->find_usable($rawCode);

        if ($code === null) {
            $this->logModel->record(null, $personId, 'failed_activation', "API: invalid code {$rawCode}");
            $this->failedLoginModel->record((string) $personId, 'activation');

            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => 'invalid_or_expired_code']);
        }

        $owner = $this->ownerSetting->get_owner();
        $existing = $this->licenseModel->get_for_person($personId);
        $expiry = $code->duration_days > 0 ? date('Y-m-d H:i:s', time() + ($code->duration_days * 86400)) : null;

        $licenseData = [
            'person_id'          => $personId,
            'subscription_id'    => $code->subscription_id,
            'activation_code_id' => $code->activation_code_id,
            'status'             => LicenseModel::STATUS_ACTIVE,
            'start_date'         => date('Y-m-d H:i:s'),
            'expiry_date'        => $expiry,
            'max_devices'        => $code->max_devices,
            'last_verified_at'   => date('Y-m-d H:i:s'),
            'created_by_owner'   => $owner->person_id ?? null,
        ];

        if ($existing === null) {
            $licenseData['license_uuid'] = bin2hex(random_bytes(16));
            $licenseId = $this->licenseModel->insert($licenseData);
        } else {
            $licenseId = $existing->license_id;
            $this->licenseModel->update($licenseId, $licenseData);
        }

        $this->codeModel->update($code->activation_code_id, ['use_count' => $code->use_count + 1]);
        $this->logModel->record($licenseId, $personId, 'activation', 'License activated via API');
        $this->audit->log($personId, 'activation', 'licensing', null, $code->code);
        $this->notificationModel->push($personId, 'account_activated', lang('License.notify_account_activated'), '');

        return $this->response->setJSON(['success' => true, 'license' => $this->licenseModel->find($licenseId)]);
    }

    public function postVerify(): ResponseInterface
    {
        $personId = $this->authedPersonId();

        if ($personId === null) {
            return $this->response->setStatusCode(401)->setJSON(['success' => false, 'error' => 'not_authenticated']);
        }

        $license = $this->licenseModel->get_for_person($personId);

        if ($license === null) {
            return $this->response->setJSON(['success' => false, 'status' => 'not_found']);
        }

        $status = $this->licenseModel->resolve_status($license);
        $this->licenseModel->update($license->license_id, ['last_verified_at' => date('Y-m-d H:i:s')]);

        return $this->response->setJSON([
            'success'     => $status === LicenseModel::STATUS_ACTIVE,
            'status'      => $status,
            'expiry_date' => $license->expiry_date,
        ]);
    }

    public function postRenew(): ResponseInterface
    {
        $personId = $this->authedPersonId();

        if ($personId === null) {
            return $this->response->setStatusCode(401)->setJSON(['success' => false, 'error' => 'not_authenticated']);
        }

        $rawCode = trim((string) $this->request->getJsonVar('activation_code'));
        $code = $this->codeModel->find_usable($rawCode);
        $license = $this->licenseModel->get_for_person($personId);

        if ($code === null || $license === null) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => 'invalid_code_or_no_license']);
        }

        $base = ($license->expiry_date && strtotime($license->expiry_date) > time()) ? strtotime($license->expiry_date) : time();
        $newExpiry = $code->duration_days > 0 ? date('Y-m-d H:i:s', $base + ($code->duration_days * 86400)) : null;

        $this->licenseModel->update($license->license_id, ['status' => LicenseModel::STATUS_ACTIVE, 'expiry_date' => $newExpiry]);
        $this->codeModel->update($code->activation_code_id, ['use_count' => $code->use_count + 1]);
        $this->logModel->record($license->license_id, $personId, 'license_renewed', 'Renewed via API');

        return $this->response->setJSON(['success' => true, 'expiry_date' => $newExpiry]);
    }

    public function postDeviceRegister(): ResponseInterface
    {
        $personId = $this->authedPersonId();

        if ($personId === null) {
            return $this->response->setStatusCode(401)->setJSON(['success' => false, 'error' => 'not_authenticated']);
        }

        $license = $this->licenseModel->get_for_person($personId);

        if ($license === null || !$this->licenseModel->is_valid($license)) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'error' => 'license_not_active']);
        }

        $deviceHash = hash('sha256', (string) $this->request->getJsonVar('machine_id'));
        $existingDevice = $this->deviceModel->find_by_hash($license->license_id, $deviceHash);

        if ($existingDevice === null && $this->deviceModel->active_count($license->license_id) >= $license->max_devices) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'error' => 'device_limit_reached']);
        }

        $payload = [
            'license_id'       => $license->license_id,
            'device_name'      => $this->request->getJsonVar('device_name'),
            'operating_system' => $this->request->getJsonVar('os'),
            'app_version'      => $this->request->getJsonVar('app_version'),
            'device_hash'      => $deviceHash,
            'ip_address'       => $this->request->getIPAddress(),
            'status'           => 'active',
            'last_login_at'    => date('Y-m-d H:i:s'),
        ];

        if ($existingDevice === null) {
            $this->deviceModel->insert($payload);
            $this->logModel->record($license->license_id, $personId, 'device_added', 'Device registered via API');
        } else {
            $this->deviceModel->update($existingDevice->license_device_id, $payload);
        }

        $this->licenseModel->update($license->license_id, ['device_count' => $this->deviceModel->active_count($license->license_id)]);

        return $this->response->setJSON(['success' => true]);
    }

    public function postDeviceRemove(): ResponseInterface
    {
        $personId = $this->authedPersonId();

        if ($personId === null) {
            return $this->response->setStatusCode(401)->setJSON(['success' => false, 'error' => 'not_authenticated']);
        }

        $license = $this->licenseModel->get_for_person($personId);
        $deviceHash = hash('sha256', (string) $this->request->getJsonVar('machine_id'));
        $device = $license !== null ? $this->deviceModel->find_by_hash($license->license_id, $deviceHash) : null;

        if ($device === null) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => 'device_not_found']);
        }

        $this->deviceModel->update($device->license_device_id, ['status' => 'removed']);
        $this->licenseModel->update($license->license_id, ['device_count' => $this->deviceModel->active_count($license->license_id)]);
        $this->logModel->record($license->license_id, $personId, 'device_removed', 'Device removed via API');

        return $this->response->setJSON(['success' => true]);
    }

    public function getSubscriptionStatus(): ResponseInterface
    {
        $personId = $this->authedPersonId();

        if ($personId === null) {
            return $this->response->setStatusCode(401)->setJSON(['success' => false, 'error' => 'not_authenticated']);
        }

        $license = $this->licenseModel->get_for_person($personId);

        if ($license === null) {
            return $this->response->setJSON(['success' => true, 'status' => 'not_activated']);
        }

        return $this->response->setJSON([
            'success'     => true,
            'status'      => $this->licenseModel->resolve_status($license),
            'expiry_date' => $license->expiry_date,
            'max_devices' => $license->max_devices,
            'device_count' => $license->device_count,
        ]);
    }

    public function getLicenseInfo(): ResponseInterface
    {
        $personId = $this->authedPersonId();

        if ($personId === null) {
            return $this->response->setStatusCode(401)->setJSON(['success' => false, 'error' => 'not_authenticated']);
        }

        $license = $this->licenseModel->get_for_person($personId);

        if ($license === null) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => 'no_license']);
        }

        return $this->response->setJSON(['success' => true, 'license' => $license]);
    }
}
