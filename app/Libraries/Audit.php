<?php

namespace App\Libraries;

use App\Models\AuditLog;
use Config\Services;

/**
 * Audit
 *
 * Single, reusable entry point for writing to the enterprise audit trail
 * (audit_logs). Every controller that performs a sensitive/owner action
 * should call Audit::log() instead of inserting into AuditLog directly,
 * so that IP/User-Agent/OS/Browser parsing lives in exactly one place.
 */
class Audit
{
    private AuditLog $model;

    public function __construct()
    {
        $this->model = model(AuditLog::class);
    }

    public function log(?int $personId, string $action, ?string $module = null, mixed $oldValue = null, mixed $newValue = null): void
    {
        $request = Services::request();
        $userAgent = (string) $request->getUserAgent();

        $this->model->insert([
            'person_id'        => $personId,
            'action'           => $action,
            'module'           => $module,
            'old_value'        => $oldValue !== null ? (is_scalar($oldValue) ? (string) $oldValue : json_encode($oldValue)) : null,
            'new_value'        => $newValue !== null ? (is_scalar($newValue) ? (string) $newValue : json_encode($newValue)) : null,
            'ip_address'       => $request->getIPAddress(),
            'user_agent'       => $userAgent,
            'operating_system' => $this->parse_os($userAgent),
            'browser'          => $this->parse_browser($userAgent),
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
    }

    private function parse_os(string $ua): string
    {
        return match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Unknown',
        };
    }

    private function parse_browser(string $ua): string
    {
        return match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') && !str_contains($ua, 'Chrome') => 'Safari',
            default => 'Unknown',
        };
    }
}
