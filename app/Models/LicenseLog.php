<?php

namespace App\Models;

use CodeIgniter\Model;

class LicenseLog extends Model
{
    protected $table = 'license_logs';
    protected $primaryKey = 'license_log_id';
    protected $useAutoIncrement = true;
    protected $useTimestamps = false;
    protected $allowedFields = [
        'license_id',
        'person_id',
        'event',
        'description',
        'ip_address',
        'created_at',
    ];

    public function record(?int $license_id, ?int $person_id, string $event, string $description = '', ?string $ip = null): void
    {
        $this->insert([
            'license_id'  => $license_id,
            'person_id'   => $person_id,
            'event'       => $event,
            'description' => $description,
            'ip_address'  => $ip ?? (service('request')->getIPAddress() ?? null),
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }
}
