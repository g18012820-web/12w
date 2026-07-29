<?php

namespace App\Models;

use CodeIgniter\Model;

class Subscription extends Model
{
    protected $table = 'subscriptions';
    protected $primaryKey = 'subscription_id';
    protected $useAutoIncrement = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'name',
        'description',
        'duration_days',
        'max_devices',
        'auto_renewal',
        'grace_period_days',
        'permissions',
        'price',
        'is_active',
    ];

    public function get_permissions(object $subscription): array
    {
        return $subscription->permissions ? (json_decode($subscription->permissions, true) ?: []) : [];
    }
}
