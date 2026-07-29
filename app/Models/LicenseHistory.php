<?php

namespace App\Models;

use CodeIgniter\Model;

class LicenseHistory extends Model
{
    protected $table = 'license_history';
    protected $primaryKey = 'license_history_id';
    protected $useAutoIncrement = true;
    protected $useTimestamps = false;
    protected $allowedFields = [
        'license_id',
        'previous_status',
        'new_status',
        'previous_expiry',
        'new_expiry',
        'changed_by_owner',
        'note',
        'created_at',
    ];

    public function record(int $license_id, ?string $prevStatus, ?string $newStatus, ?string $prevExpiry, ?string $newExpiry, ?int $owner_id, string $note = ''): void
    {
        $this->insert([
            'license_id'       => $license_id,
            'previous_status'  => $prevStatus,
            'new_status'       => $newStatus,
            'previous_expiry'  => $prevExpiry,
            'new_expiry'       => $newExpiry,
            'changed_by_owner' => $owner_id,
            'note'             => $note,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
    }
}
