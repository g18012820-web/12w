<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditLog extends Model
{
    protected $table = 'audit_logs';
    protected $primaryKey = 'audit_log_id';
    protected $useAutoIncrement = true;
    protected $useTimestamps = false;
    protected $allowedFields = [
        'person_id',
        'action',
        'module',
        'old_value',
        'new_value',
        'ip_address',
        'user_agent',
        'operating_system',
        'browser',
        'created_at',
    ];
}
