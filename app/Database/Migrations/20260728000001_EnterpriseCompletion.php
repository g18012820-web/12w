<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Enterprise Completion — phase 2
 *
 * Adds the remaining enterprise-grade tables (audit, notifications,
 * settings, backups, brute-force protection) and a handful of extra,
 * additive columns on the licensing tables created in
 * 20260728000000_EnterpriseLicensing. Nothing belonging to the original
 * OpenSourcePOS schema is touched.
 */
class EnterpriseCompletion extends Migration
{
    public function up(): void
    {
        // -------------------------------------------------------------
        // Extra columns on our own tables (safe - not original POS data)
        // -------------------------------------------------------------
        $this->forge->addColumn('licenses', [
            'notes'             => ['type' => 'TEXT', 'null' => true, 'after' => 'signature'],
            'allowed_features'  => ['type' => 'TEXT', 'null' => true, 'comment' => 'JSON list of enabled features', 'after' => 'notes'],
            'activated_at'      => ['type' => 'DATETIME', 'null' => true, 'after' => 'start_date'],
        ]);

        $this->forge->addColumn('license_devices', [
            'uuid'          => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'after' => 'device_hash'],
            'browser'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'operating_system'],
            'country'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'ip_address'],
            'first_login_at' => ['type' => 'DATETIME', 'null' => true, 'after' => 'last_login_at'],
        ]);

        $this->forge->addColumn('subscriptions', [
            'description'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'name'],
            'auto_renewal'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'max_devices'],
            'grace_period_days' => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'after' => 'auto_renewal'],
            'permissions'    => ['type' => 'TEXT', 'null' => true, 'comment' => 'JSON list of feature permissions'],
        ]);

        $this->forge->addColumn('activation_codes', [
            'batch_id' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'comment' => 'Groups codes created together via bulk generation', 'after' => 'code'],
            'note'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);

        $this->forge->addColumn('owner_settings', [
            'totp_secret'      => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'totp_enabled'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);

        // -------------------------------------------------------------
        // audit_logs — enterprise-wide audit trail (distinct from the
        // lighter, licensing-specific license_logs table)
        // -------------------------------------------------------------
        $this->forge->addField([
            'audit_log_id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'person_id'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'action'       => ['type' => 'VARCHAR', 'constraint' => 60],
            'module'       => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'old_value'    => ['type' => 'TEXT', 'null' => true],
            'new_value'    => ['type' => 'TEXT', 'null' => true],
            'ip_address'   => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'operating_system' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'browser'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('audit_log_id', true);
        $this->forge->addKey('action');
        $this->forge->addKey('person_id');
        $this->forge->createTable('audit_logs', true);

        // -------------------------------------------------------------
        // notifications — per-person notification inbox
        // -------------------------------------------------------------
        $this->forge->addField([
            'notification_id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'person_id'       => ['type' => 'INT', 'unsigned' => true],
            'type'            => ['type' => 'VARCHAR', 'constraint' => 60],
            'title'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'message'         => ['type' => 'TEXT', 'null' => true],
            'is_read'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('notification_id', true);
        $this->forge->addKey('person_id');
        $this->forge->createTable('notifications', true);

        // -------------------------------------------------------------
        // system_settings — key/value store for the Settings module
        // -------------------------------------------------------------
        $this->forge->addField([
            'system_setting_id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'setting_key'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'setting_value'      => ['type' => 'TEXT', 'null' => true],
            'setting_group'      => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'general'],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('system_setting_id', true);
        $this->forge->addUniqueKey('setting_key');
        $this->forge->createTable('system_settings', true);

        // -------------------------------------------------------------
        // backup_history — manual/automatic backup runs
        // -------------------------------------------------------------
        $this->forge->addField([
            'backup_history_id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'file_name'          => ['type' => 'VARCHAR', 'constraint' => 255],
            'file_size'          => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'type'               => ['type' => 'ENUM', 'constraint' => ['manual', 'automatic'], 'default' => 'manual'],
            'status'             => ['type' => 'ENUM', 'constraint' => ['success', 'failed'], 'default' => 'success'],
            'triggered_by'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('backup_history_id', true);
        $this->forge->createTable('backup_history', true);

        // -------------------------------------------------------------
        // failed_logins — brute-force / rate-limiting support
        // -------------------------------------------------------------
        $this->forge->addField([
            'failed_login_id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'identifier'       => ['type' => 'VARCHAR', 'constraint' => 150, 'comment' => 'username, IP, or activation code attempted'],
            'context'          => ['type' => 'VARCHAR', 'constraint' => 40, 'comment' => 'login | activation'],
            'ip_address'       => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('failed_login_id', true);
        $this->forge->addKey(['identifier', 'context']);
        $this->forge->createTable('failed_logins', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('failed_logins', true);
        $this->forge->dropTable('backup_history', true);
        $this->forge->dropTable('system_settings', true);
        $this->forge->dropTable('notifications', true);
        $this->forge->dropTable('audit_logs', true);

        $this->forge->dropColumn('owner_settings', ['totp_secret', 'totp_enabled']);
        $this->forge->dropColumn('activation_codes', ['batch_id', 'note']);
        $this->forge->dropColumn('subscriptions', ['description', 'auto_renewal', 'grace_period_days', 'permissions']);
        $this->forge->dropColumn('license_devices', ['uuid', 'browser', 'country', 'first_login_at']);
        $this->forge->dropColumn('licenses', ['notes', 'allowed_features', 'activated_at']);
    }
}
