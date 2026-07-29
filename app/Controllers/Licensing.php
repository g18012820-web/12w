<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Totp;
use App\Models\ActivationCode;
use App\Models\Employee;
use App\Models\License;
use App\Models\LicenseDevice;
use App\Models\LicenseHistory;
use App\Models\LicenseLog;
use App\Models\Notification;
use App\Models\OwnerSetting;
use App\Models\Subscription;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Licensing
 *
 * Owner-only enterprise control center: dashboard statistics, user &
 * license management, activation codes, device management and security
 * (optional 2FA). Pure addition to the system - no existing controller,
 * model, view, route or table is modified.
 */
class Licensing extends Owner_Controller
{
    protected License $licenseModel;
    protected ActivationCode $codeModel;
    protected LicenseDevice $deviceModel;
    protected LicenseLog $logModel;
    protected LicenseHistory $historyModel;
    protected Subscription $subscriptionModel;
    protected Notification $notificationModel;
    protected Employee $employeeModel;
    protected Audit $audit;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->licenseModel = model(License::class);
        $this->codeModel = model(ActivationCode::class);
        $this->deviceModel = model(LicenseDevice::class);
        $this->logModel = model(LicenseLog::class);
        $this->historyModel = model(LicenseHistory::class);
        $this->subscriptionModel = model(Subscription::class);
        $this->notificationModel = model(Notification::class);
        $this->employeeModel = model(Employee::class);
        $this->audit = new Audit();
    }

    // -----------------------------------------------------------------
    // Dashboard
    // -----------------------------------------------------------------

    /** Owner dashboard: full statistics + widgets */
    public function getIndex(): string
    {
        $monthlyActivity = $this->logModel
            ->select("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as total")
            ->where('created_at >=', date('Y-m-d H:i:s', strtotime('-6 months')))
            ->groupBy('ym')
            ->orderBy('ym', 'ASC')
            ->findAll();

        $expiringSoon = $this->licenseModel
            ->where('status', License::STATUS_ACTIVE)
            ->where('expiry_date IS NOT NULL')
            ->where('expiry_date <=', date('Y-m-d H:i:s', strtotime('+7 days')))
            ->orderBy('expiry_date', 'ASC')
            ->findAll(10);

        $data = [
            'total_users'        => $this->licenseModel->total_users(),
            'active_licenses'    => $this->licenseModel->count_by_status(License::STATUS_ACTIVE),
            'pending_licenses'   => $this->licenseModel->count_by_status(License::STATUS_PENDING),
            'suspended_licenses' => $this->licenseModel->count_by_status(License::STATUS_SUSPENDED),
            'expired_licenses'   => $this->licenseModel->count_by_status(License::STATUS_EXPIRED),
            'total_licenses'     => $this->licenseModel->countAllResults(),
            'total_devices'      => $this->deviceModel->where('status', 'active')->countAllResults(),
            'total_codes'        => $this->codeModel->countAllResults(),
            'total_subscriptions' => $this->subscriptionModel->countAllResults(),
            'todays_logins'      => $this->logModel->where('event', 'login')->where('created_at >=', date('Y-m-d 00:00:00'))->countAllResults(),
            'monthly_activity'   => $monthlyActivity,
            'expiring_soon'      => $expiringSoon,
            'recent_events'      => $this->logModel->orderBy('license_log_id', 'DESC')->findAll(20),
        ];

        return view('licensing/index', $data);
    }

    // -----------------------------------------------------------------
    // Activation codes
    // -----------------------------------------------------------------

    public function getCodes(): string
    {
        $q = $this->request->getGet('q');
        $activeOnly = $this->request->getGet('active') !== null ? (bool) $this->request->getGet('active') : null;

        return view('licensing/codes', [
            'codes'         => $this->codeModel->search($q, $activeOnly),
            'subscriptions' => $this->subscriptionModel->where('is_active', 1)->findAll(),
            'q'             => $q,
        ]);
    }

    public function postCreateCode(): ResponseInterface
    {
        $rules = [
            'max_uses'      => 'required|integer|greater_than[0]',
            'max_devices'   => 'required|integer|greater_than[0]',
            'duration_days' => 'permit_empty|integer',
        ];

        if (!$this->validate($rules)) {
            return redirect()->to(site_url('licensing/codes'))->with('error', implode(' ', $this->validator->getErrors()));
        }

        $code = $this->codeModel->generate_code();

        $this->codeModel->insert([
            'code'             => $code,
            'subscription_id'  => $this->request->getPost('subscription_id') ?: null,
            'max_uses'         => (int) $this->request->getPost('max_uses'),
            'max_devices'      => (int) $this->request->getPost('max_devices'),
            'duration_days'    => (int) $this->request->getPost('duration_days'),
            'is_active'        => 1,
            'expires_at'       => $this->request->getPost('expires_at') ?: null,
            'note'             => $this->request->getPost('note'),
            'created_by_owner' => $this->owner->person_id,
        ]);

        $this->logModel->record(null, $this->owner->person_id, 'code_created', "Activation code {$code} created");
        $this->audit->log($this->owner->person_id, 'code_created', 'licensing', null, $code);

        return redirect()->to(site_url('licensing/codes'))->with('message', lang('License.code_created') . ': ' . $code);
    }

    /** "Generate Bulk Codes" / "Generate Random Codes" */
    public function postBulkCodes(): ResponseInterface
    {
        $rules = [
            'count'         => 'required|integer|greater_than[0]|less_than_equal_to[500]',
            'max_uses'      => 'required|integer|greater_than[0]',
            'max_devices'   => 'required|integer|greater_than[0]',
            'duration_days' => 'permit_empty|integer',
        ];

        if (!$this->validate($rules)) {
            return redirect()->to(site_url('licensing/codes'))->with('error', implode(' ', $this->validator->getErrors()));
        }

        $codes = $this->codeModel->generate_bulk(
            (int) $this->request->getPost('count'),
            [
                'subscription_id' => $this->request->getPost('subscription_id') ?: null,
                'max_uses'        => (int) $this->request->getPost('max_uses'),
                'max_devices'     => (int) $this->request->getPost('max_devices'),
                'duration_days'   => (int) $this->request->getPost('duration_days'),
                'expires_at'      => $this->request->getPost('expires_at') ?: null,
            ],
            $this->owner->person_id
        );

        $this->logModel->record(null, $this->owner->person_id, 'bulk_codes_created', count($codes) . ' codes generated');
        $this->audit->log($this->owner->person_id, 'bulk_codes_created', 'licensing', null, count($codes));

        return redirect()->to(site_url('licensing/codes'))->with('message', count($codes) . ' ' . lang('License.code_created'));
    }

    /** Export all activation codes as CSV */
    public function getExportCodes(): ResponseInterface
    {
        $codes = $this->codeModel->orderBy('activation_code_id', 'DESC')->findAll();

        return $this->streamCsv('activation_codes.csv', ['Code', 'Batch', 'Uses', 'Max Uses', 'Max Devices', 'Duration (days)', 'Active', 'Expires At'], $codes, static fn ($c) => [
            $c->code, $c->batch_id, $c->use_count, $c->max_uses, $c->max_devices, $c->duration_days, $c->is_active ? 'yes' : 'no', $c->expires_at,
        ]);
    }

    public function postToggleCode(int $activation_code_id): ResponseInterface
    {
        $code = $this->codeModel->find($activation_code_id);

        if ($code === null) {
            return redirect()->to(site_url('licensing/codes'));
        }

        $this->codeModel->update($activation_code_id, ['is_active' => $code->is_active ? 0 : 1]);
        $this->logModel->record(null, $this->owner->person_id, 'code_toggled', "Activation code {$code->code} toggled");
        $this->audit->log($this->owner->person_id, 'code_toggled', 'licensing', $code->is_active, !$code->is_active);

        return redirect()->to(site_url('licensing/codes'));
    }

    public function postDeleteCode(int $activation_code_id): ResponseInterface
    {
        $code = $this->codeModel->find($activation_code_id);
        $this->codeModel->delete($activation_code_id);

        if ($code !== null) {
            $this->logModel->record(null, $this->owner->person_id, 'code_deleted', "Activation code {$code->code} deleted");
            $this->audit->log($this->owner->person_id, 'code_deleted', 'licensing', $code->code, null);
        }

        return redirect()->to(site_url('licensing/codes'));
    }

    // -----------------------------------------------------------------
    // Users & Licenses
    // -----------------------------------------------------------------

    /** Search / filter every license (i.e. every user) with their devices */
    public function getUsers(): string
    {
        $status = $this->request->getGet('status');
        $q = $this->request->getGet('q');

        $licenses = $this->licenseModel->search(['status' => $status, 'q' => $q], 500);

        foreach ($licenses as &$license) {
            $license->devices = $this->deviceModel->where('license_id', $license->license_id)->findAll();
        }

        return view('licensing/users', [
            'licenses'      => $licenses,
            'subscriptions' => $this->subscriptionModel->where('is_active', 1)->findAll(),
            'status'        => $status,
            'q'             => $q,
        ]);
    }

    public function getExportUsersCsv(): ResponseInterface
    {
        $licenses = $this->licenseModel->findAll();

        return $this->streamCsv('licenses.csv', ['Person ID', 'Status', 'Start', 'Expiry', 'Max Devices', 'Device Count', 'Last Verified'], $licenses, static fn ($l) => [
            $l->person_id, $l->status, $l->start_date, $l->expiry_date, $l->max_devices, $l->device_count, $l->last_verified_at,
        ]);
    }

    /** PDF export - reuses the existing, security-hardened create_pdf() helper (app/Helpers/dompdf_helper.php) */
    public function getExportUsersPdf(): void
    {
        helper('dompdf');
        $licenses = $this->licenseModel->findAll();
        $html = view('licensing/users_pdf', ['licenses' => $licenses]);
        create_pdf($html, 'licenses');
    }

    /** Owner action: change a license's status directly (Suspend / Block / Reactivate / Disable) */
    public function postSetStatus(int $license_id): ResponseInterface
    {
        $license = $this->licenseModel->find($license_id);

        if ($license === null) {
            return redirect()->to(site_url('licensing/users'));
        }

        $newStatus = $this->request->getPost('status');
        $allowed = [License::STATUS_ACTIVE, License::STATUS_SUSPENDED, License::STATUS_BLOCKED, License::STATUS_DISABLED];

        if (!in_array($newStatus, $allowed, true)) {
            return redirect()->to(site_url('licensing/users'));
        }

        $this->licenseModel->update($license_id, ['status' => $newStatus]);
        $this->historyModel->record($license_id, $license->status, $newStatus, $license->expiry_date, $license->expiry_date, $this->owner->person_id, 'Owner status change');
        $this->logModel->record($license_id, $this->owner->person_id, 'status_changed', "Status set to {$newStatus} by owner");
        $this->audit->log($this->owner->person_id, 'license_status_changed', 'licensing', $license->status, $newStatus);

        $title = match ($newStatus) {
            License::STATUS_ACTIVE     => lang('License.notify_account_activated'),
            License::STATUS_SUSPENDED  => lang('License.notify_account_suspended'),
            default                    => lang('License.status_updated'),
        };
        $this->notificationModel->push((int) $license->person_id, 'license_status', $title, '');

        return redirect()->to(site_url('licensing/users'))->with('message', lang('License.status_updated'));
    }

    /** Owner action: extend / renew a license's expiry */
    public function postRenew(int $license_id): ResponseInterface
    {
        $license = $this->licenseModel->find($license_id);

        if ($license === null) {
            return redirect()->to(site_url('licensing/users'));
        }

        $days = (int) $this->request->getPost('days');
        $base = ($license->expiry_date && strtotime($license->expiry_date) > time()) ? strtotime($license->expiry_date) : time();
        $newExpiry = date('Y-m-d H:i:s', $base + ($days * 86400));

        $this->licenseModel->update($license_id, [
            'status'      => License::STATUS_ACTIVE,
            'expiry_date' => $newExpiry,
        ]);
        $this->historyModel->record($license_id, $license->status, License::STATUS_ACTIVE, $license->expiry_date, $newExpiry, $this->owner->person_id, "Renewed +{$days} days");
        $this->logModel->record($license_id, $this->owner->person_id, 'license_renewed', "Renewed by {$days} days");
        $this->audit->log($this->owner->person_id, 'license_renewed', 'licensing', $license->expiry_date, $newExpiry);
        $this->notificationModel->push((int) $license->person_id, 'subscription_renewed', lang('License.notify_subscription_renewed'), '');

        return redirect()->to(site_url('licensing/users'))->with('message', lang('License.renewed'));
    }

    /** Owner action: soft-delete a license ("Delete User") */
    public function postDeleteLicense(int $license_id): ResponseInterface
    {
        $license = $this->licenseModel->find($license_id);
        $this->licenseModel->delete($license_id);

        if ($license !== null) {
            $this->logModel->record($license_id, $this->owner->person_id, 'license_deleted', 'License soft-deleted by owner');
            $this->audit->log($this->owner->person_id, 'license_deleted', 'licensing', $license_id, null);
        }

        return redirect()->to(site_url('licensing/users'));
    }

    /** Owner action: restore a soft-deleted license ("Restore User") */
    public function postRestoreLicense(int $license_id): ResponseInterface
    {
        $builder = $this->licenseModel->builder();
        $builder->set('deleted_at', null)->where('license_id', $license_id)->update();

        $this->logModel->record($license_id, $this->owner->person_id, 'license_restored', 'License restored by owner');
        $this->audit->log($this->owner->person_id, 'license_restored', 'licensing', null, $license_id);

        return redirect()->to(site_url('licensing/users'));
    }

    /** Owner action: reset a user's password (delegates to the existing, unmodified Employee model) */
    public function postResetPassword(int $person_id): ResponseInterface
    {
        $tempPassword = bin2hex(random_bytes(5));

        $this->employeeModel->change_password([
            'password'  => $tempPassword,
            'person_id' => $person_id,
        ], $person_id);

        $this->logModel->record(null, $this->owner->person_id, 'password_reset', "Password reset for person #{$person_id} by owner");
        $this->audit->log($this->owner->person_id, 'password_reset', 'licensing', null, $person_id);
        $this->notificationModel->push($person_id, 'password_changed', lang('License.notify_password_changed'), '');

        return redirect()->to(site_url('licensing/users'))->with('message', lang('License.temp_password') . ': ' . $tempPassword);
    }

    /** Owner action: assign/replace the activation code driving a license ("Assign Activation Code") */
    public function postAssignCode(int $license_id): ResponseInterface
    {
        $license = $this->licenseModel->find($license_id);
        $code = $this->codeModel->find_usable((string) $this->request->getPost('code'));

        if ($license === null || $code === null) {
            return redirect()->to(site_url('licensing/users'))->with('error', lang('License.invalid_code'));
        }

        $expiry = $code->duration_days > 0 ? date('Y-m-d H:i:s', time() + ($code->duration_days * 86400)) : null;

        $this->licenseModel->update($license_id, [
            'activation_code_id' => $code->activation_code_id,
            'subscription_id'    => $code->subscription_id,
            'max_devices'        => $code->max_devices,
            'status'             => License::STATUS_ACTIVE,
            'expiry_date'        => $expiry,
        ]);
        $this->codeModel->update($code->activation_code_id, ['use_count' => $code->use_count + 1]);
        $this->audit->log($this->owner->person_id, 'code_assigned', 'licensing', null, $code->code);

        return redirect()->to(site_url('licensing/users'))->with('message', lang('License.status_updated'));
    }

    /** Owner action: change a license's subscription plan ("Change Subscription") */
    public function postChangeSubscription(int $license_id): ResponseInterface
    {
        $subscriptionId = (int) $this->request->getPost('subscription_id');
        $subscription = $this->subscriptionModel->find($subscriptionId);

        if ($subscription === null) {
            return redirect()->to(site_url('licensing/users'));
        }

        $this->licenseModel->update($license_id, [
            'subscription_id' => $subscriptionId,
            'max_devices'     => $subscription->max_devices,
        ]);
        $this->audit->log($this->owner->person_id, 'subscription_changed', 'licensing', null, $subscription->name);

        return redirect()->to(site_url('licensing/users'))->with('message', lang('License.status_updated'));
    }

    // -----------------------------------------------------------------
    // Devices
    // -----------------------------------------------------------------

    /** Owner action: remove / block a specific device from a license */
    public function postDeviceAction(int $license_device_id): ResponseInterface
    {
        $device = $this->deviceModel->find($license_device_id);

        if ($device === null) {
            return redirect()->to(site_url('licensing/users'));
        }

        $action = $this->request->getPost('action');

        if ($action === 'remove') {
            $this->deviceModel->update($license_device_id, ['status' => 'removed']);
            $this->licenseModel->update($device->license_id, ['device_count' => max(0, $this->deviceModel->active_count($device->license_id))]);
            $this->logModel->record($device->license_id, $this->owner->person_id, 'device_removed', "Device {$device->device_name} removed by owner");
        } elseif ($action === 'block') {
            $this->deviceModel->update($license_device_id, ['status' => 'blocked']);
            $this->logModel->record($device->license_id, $this->owner->person_id, 'device_blocked', "Device {$device->device_name} blocked by owner");
        } elseif ($action === 'allow') {
            $this->deviceModel->update($license_device_id, ['status' => 'active']);
            $this->logModel->record($device->license_id, $this->owner->person_id, 'device_allowed', "Device {$device->device_name} allowed by owner");
        }

        $this->audit->log($this->owner->person_id, 'device_' . $action, 'licensing', null, $device->device_name);

        return redirect()->to(site_url('licensing/users'));
    }

    public function postRenameDevice(int $license_device_id): ResponseInterface
    {
        $this->deviceModel->rename($license_device_id, (string) $this->request->getPost('device_name'));

        return redirect()->to(site_url('licensing/users'));
    }

    /** "Reset Devices" - clears every device bound to a license so it can be re-activated elsewhere */
    public function postResetDevices(int $license_id): ResponseInterface
    {
        $this->deviceModel->reset_for_license($license_id);
        $this->licenseModel->update($license_id, ['device_count' => 0]);
        $this->logModel->record($license_id, $this->owner->person_id, 'devices_reset', 'All devices reset by owner');
        $this->audit->log($this->owner->person_id, 'devices_reset', 'licensing', null, $license_id);

        return redirect()->to(site_url('licensing/users'));
    }

    // -----------------------------------------------------------------
    // Security (optional Owner 2FA)
    // -----------------------------------------------------------------

    public function getSecurity(): string
    {
        $ownerSettingModel = model(OwnerSetting::class);
        $owner = $ownerSettingModel->get_owner();

        $pendingSecret = session()->get('pending_totp_secret');

        return view('licensing/security', [
            'owner'         => $owner,
            'pendingSecret' => $pendingSecret,
        ]);
    }

    public function postEnableTotp(): ResponseInterface
    {
        $secret = Totp::generate_secret();
        session()->set('pending_totp_secret', $secret);

        return redirect()->to(site_url('licensing/security'));
    }

    public function postConfirmTotp(): ResponseInterface
    {
        $secret = session()->get('pending_totp_secret');
        $code = (string) $this->request->getPost('code');

        if (!$secret || !Totp::verify($secret, $code)) {
            return redirect()->to(site_url('licensing/security'))->with('error', lang('License.invalid_2fa_code'));
        }

        $ownerSettingModel = model(OwnerSetting::class);
        $owner = $ownerSettingModel->get_owner();
        $ownerSettingModel->update($owner->owner_setting_id, ['totp_secret' => $secret, 'totp_enabled' => 1]);
        session()->remove('pending_totp_secret');
        session()->set('owner_2fa_verified', true);
        $this->audit->log($this->owner->person_id, '2fa_enabled', 'security', null, null);

        return redirect()->to(site_url('licensing/security'))->with('message', lang('License.two_factor_enabled'));
    }

    public function postDisableTotp(): ResponseInterface
    {
        $ownerSettingModel = model(OwnerSetting::class);
        $owner = $ownerSettingModel->get_owner();
        $ownerSettingModel->update($owner->owner_setting_id, ['totp_enabled' => 0, 'totp_secret' => null]);
        $this->audit->log($this->owner->person_id, '2fa_disabled', 'security', null, null);

        return redirect()->to(site_url('licensing/security'))->with('message', lang('License.two_factor_disabled'));
    }

    // -----------------------------------------------------------------
    // Shared helper
    // -----------------------------------------------------------------

    private function streamCsv(string $filename, array $headers, array $rows, callable $mapRow): ResponseInterface
    {
        $out = fopen('php://temp', 'w+');
        fputcsv($out, $headers);

        foreach ($rows as $row) {
            fputcsv($out, $mapRow($row));
        }

        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return $this->response
            ->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', "attachment; filename=\"{$filename}\"")
            ->setBody($csv);
    }
}
