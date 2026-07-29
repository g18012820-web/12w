<?php

namespace App\Models;

use CodeIgniter\Model;

class LicenseDevice extends Model
{
    protected $table = 'license_devices';
    protected $primaryKey = 'license_device_id';
    protected $useAutoIncrement = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'license_id',
        'device_name',
        'operating_system',
        'browser',
        'app_version',
        'device_hash',
        'uuid',
        'ip_address',
        'country',
        'status',
        'last_login_at',
        'first_login_at',
    ];

    public function active_count(int $license_id): int
    {
        return $this->where('license_id', $license_id)->where('status', 'active')->countAllResults();
    }

    public function find_by_hash(int $license_id, string $device_hash): ?object
    {
        return $this->where('license_id', $license_id)->where('device_hash', $device_hash)->first();
    }

    /** Owner action: reset all devices bound to a license (e.g. after switching hardware) */
    public function reset_for_license(int $license_id): void
    {
        $this->where('license_id', $license_id)->set(['status' => 'removed'])->update();
    }

    public function rename(int $license_device_id, string $newName): void
    {
        $this->update($license_device_id, ['device_name' => $newName]);
    }
}
