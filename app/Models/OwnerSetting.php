<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * OwnerSetting model
 *
 * owner_settings always has at most one row: it identifies which single
 * existing `person` record is the Owner. There is deliberately no
 * "create owner" flow in the UI/API - it is provisioned once, out of band
 * (e.g. via a seeder/CLI command by whoever deploys the system), matching
 * the requirement that no new Owner can be created from inside the app.
 */
class OwnerSetting extends Model
{
    protected $table = 'owner_settings';
    protected $primaryKey = 'owner_setting_id';
    protected $useAutoIncrement = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'person_id',
        'owner_secret',
        'company_name',
        'default_max_devices',
        'totp_secret',
        'totp_enabled',
    ];

    public function get_owner(): ?object
    {
        return $this->first();
    }

    public function is_owner(int $person_id): bool
    {
        $owner = $this->get_owner();

        return $owner !== null && (int) $owner->person_id === $person_id;
    }

    public function get_secret(): string
    {
        $owner = $this->get_owner();

        return $owner->owner_secret ?? '';
    }

    public function totp_is_enabled(): bool
    {
        $owner = $this->get_owner();

        return $owner !== null && (bool) $owner->totp_enabled && !empty($owner->totp_secret);
    }
}
