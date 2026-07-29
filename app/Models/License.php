<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * License model
 *
 * Represents a single, owner-issued license bound to one person account.
 * Part of the additive Enterprise Licensing module - does not alter any
 * existing table or model.
 */
class License extends Model
{
    protected $table = 'licenses';
    protected $primaryKey = 'license_id';
    protected $useAutoIncrement = true;
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';
    protected $allowedFields = [
        'license_uuid',
        'person_id',
        'subscription_id',
        'activation_code_id',
        'status',
        'start_date',
        'activated_at',
        'expiry_date',
        'max_devices',
        'device_count',
        'last_verified_at',
        'signature',
        'notes',
        'allowed_features',
        'created_by_owner',
    ];

    public const STATUS_PENDING   = 'pending';
    public const STATUS_ACTIVE    = 'active';
    public const STATUS_EXPIRED   = 'expired';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_BLOCKED   = 'blocked';
    public const STATUS_DISABLED  = 'disabled';

    /**
     * Returns the license belonging to a given person, or null if none exists.
     */
    public function get_for_person(int $person_id): ?object
    {
        return $this->where('person_id', $person_id)->first();
    }

    /**
     * Computes the current, authoritative status of a license, lazily
     * flipping it to 'expired' if its expiry_date has passed.
     */
    public function resolve_status(object $license): string
    {
        if (
            $license->status === self::STATUS_ACTIVE
            && $license->expiry_date !== null
            && strtotime($license->expiry_date) < time()
        ) {
            $this->update($license->license_id, ['status' => self::STATUS_EXPIRED]);

            return self::STATUS_EXPIRED;
        }

        return $license->status;
    }

    /**
     * Whether a license currently grants access to the system.
     */
    public function is_valid(object $license): bool
    {
        return $this->resolve_status($license) === self::STATUS_ACTIVE;
    }

    /**
     * Builds an HMAC signature for a license so that its core fields
     * cannot be silently tampered with in the database or in transit.
     */
    /**
     * Search/filter licenses for the Owner's "Users & Licenses" screen.
     *
     * @param array{status?: string, q?: string} $filters
     */
    public function search(array $filters = [], int $limit = 100, int $offset = 0)
    {
        $builder = $this->builder();

        if (!empty($filters['status'])) {
            $builder->where('status', $filters['status']);
        }

        if (!empty($filters['q']) && is_numeric($filters['q'])) {
            $builder->where('person_id', (int) $filters['q']);
        }

        return $builder->orderBy('license_id', 'DESC')->get($limit, $offset)->getResult();
    }

    public function count_by_status(string $status): int
    {
        return $this->where('status', $status)->countAllResults();
    }

    /** Distinct persons who ever held a license == "Users" in the Owner Dashboard sense */
    public function total_users(): int
    {
        return (int) $this->distinct()->select('person_id')->countAllResults();
    }

    public function get_allowed_features(object $license): array
    {
        return $license->allowed_features ? (json_decode($license->allowed_features, true) ?: []) : [];
    }

    public function set_allowed_features(int $license_id, array $features): void
    {
        $this->update($license_id, ['allowed_features' => json_encode(array_values($features))]);
    }

    public function sign(int $license_id, string $license_uuid, string $status, ?string $expiry_date, string $secret): string
    {
        $payload = $license_id . '|' . $license_uuid . '|' . $status . '|' . ($expiry_date ?? '');

        return hash_hmac('sha256', $payload, $secret);
    }
}
