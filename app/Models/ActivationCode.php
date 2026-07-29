<?php

namespace App\Models;

use CodeIgniter\Model;

class ActivationCode extends Model
{
    protected $table = 'activation_codes';
    protected $primaryKey = 'activation_code_id';
    protected $useAutoIncrement = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'code',
        'batch_id',
        'subscription_id',
        'max_uses',
        'use_count',
        'max_devices',
        'duration_days',
        'is_active',
        'expires_at',
        'note',
        'created_by_owner',
    ];

    /**
     * Generates a human-friendly, high-entropy activation code, e.g. OSPOS-8F3K-9QRT-2ZXP
     */
    public function generate_code(): string
    {
        $groups = [];
        for ($i = 0; $i < 3; $i++) {
            $groups[] = strtoupper(bin2hex(random_bytes(2)));
        }

        return 'OSPOS-' . implode('-', $groups);
    }

    public function find_usable(string $code): ?object
    {
        $row = $this->where('code', $code)->first();

        if (
            $row === null
            || !$row->is_active
            || $row->use_count >= $row->max_uses
            || ($row->expires_at !== null && strtotime($row->expires_at) < time())
        ) {
            return null;
        }

        return $row;
    }

    /**
     * Generates $count codes sharing one batch_id in a single call, per the
     * "Generate Bulk Codes" / "Generate Random Codes" requirement.
     *
     * @return string[] the generated codes
     */
    public function generate_bulk(int $count, array $template, int $created_by_owner): array
    {
        $batchId = bin2hex(random_bytes(8));
        $codes = [];
        $rows = [];

        for ($i = 0; $i < $count; $i++) {
            $code = $this->generate_code();
            $codes[] = $code;
            $rows[] = array_merge($template, [
                'code'             => $code,
                'batch_id'         => $batchId,
                'use_count'        => 0,
                'is_active'        => 1,
                'created_by_owner' => $created_by_owner,
            ]);
        }

        $this->insertBatch($rows);

        return $codes;
    }

    public function search(?string $q = null, ?bool $activeOnly = null, int $limit = 200)
    {
        $builder = $this->builder();

        if ($q) {
            $builder->like('code', $q);
        }

        if ($activeOnly !== null) {
            $builder->where('is_active', $activeOnly ? 1 : 0);
        }

        return $builder->orderBy('activation_code_id', 'DESC')->get($limit)->getResult();
    }
}
