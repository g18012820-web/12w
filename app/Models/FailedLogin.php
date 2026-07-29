<?php

namespace App\Models;

use CodeIgniter\Model;

class FailedLogin extends Model
{
    protected $table = 'failed_logins';
    protected $primaryKey = 'failed_login_id';
    protected $useAutoIncrement = true;
    protected $useTimestamps = false;
    protected $allowedFields = ['identifier', 'context', 'ip_address', 'created_at'];

    /** Rate limiting: how many failures for this identifier/context in the last $minutes minutes */
    public function recent_failures(string $identifier, string $context, int $minutes = 15): int
    {
        return $this->where('identifier', $identifier)
            ->where('context', $context)
            ->where('created_at >=', date('Y-m-d H:i:s', time() - ($minutes * 60)))
            ->countAllResults();
    }

    public function record(string $identifier, string $context, ?string $ip = null): void
    {
        $this->insert([
            'identifier' => $identifier,
            'context'    => $context,
            'ip_address' => $ip ?? (service('request')->getIPAddress() ?? null),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
