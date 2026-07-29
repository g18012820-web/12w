<?php

namespace App\Models;

use CodeIgniter\Model;

class SystemSetting extends Model
{
    protected $table = 'system_settings';
    protected $primaryKey = 'system_setting_id';
    protected $useAutoIncrement = true;
    protected $allowedFields = ['setting_key', 'setting_value', 'setting_group', 'updated_at'];

    public function get_value(string $key, mixed $default = null): mixed
    {
        $row = $this->where('setting_key', $key)->first();

        return $row->setting_value ?? $default;
    }

    public function set_value(string $key, mixed $value, string $group = 'general'): void
    {
        $existing = $this->where('setting_key', $key)->first();
        $data = ['setting_key' => $key, 'setting_value' => $value, 'setting_group' => $group, 'updated_at' => date('Y-m-d H:i:s')];

        if ($existing === null) {
            $this->insert($data);
        } else {
            $this->update($existing->system_setting_id, $data);
        }
    }

    public function get_group(string $group): array
    {
        $rows = $this->where('setting_group', $group)->findAll();
        $out = [];

        foreach ($rows as $row) {
            $out[$row->setting_key] = $row->setting_value;
        }

        return $out;
    }
}
