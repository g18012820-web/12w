<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Enterprise License & Owner Management Integration
 *
 * Adds a full owner-controlled licensing system on top of OpenSourcePOS
 * without touching any existing table, controller, view or language file.
 *
 * New tables:
 *  - owner_settings     : single-row table identifying the Owner account
 *  - subscriptions      : subscription plan catalogue (Trial, Monthly, Yearly, Lifetime, ...)
 *  - licenses           : one license per person/installation
 *  - activation_codes   : codes the Owner issues to activate a license
 *  - license_devices    : devices bound to a license
 *  - license_logs       : audit trail of every licensing event
 *  - license_history     : renewal / status change history for a license
 */
class EnterpriseLicensing extends Migration
{
    public function up(): void
    {
        // -----------------------------------------------------------------
        // owner_settings — single row, holds the one and only Owner account
        // -----------------------------------------------------------------
        $this->forge->addField([
            'owner_setting_id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'person_id'        => ['type' => 'INT', 'unsigned' => true, 'comment' => 'FK to existing person table - the Owner'],
            'owner_secret'     => ['type' => 'VARCHAR', 'constraint' => 255, 'comment' => 'HMAC secret used to sign licenses/activation codes'],
            'company_name'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'default_max_devices' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('owner_setting_id', true);
        $this->forge->addUniqueKey('person_id');
        $this->forge->createTable('owner_settings', true);

        // -----------------------------------------------------------------
        // subscriptions — subscription plan catalogue
        // -----------------------------------------------------------------
        $this->forge->addField([
            'subscription_id'   => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'name'               => ['type' => 'VARCHAR', 'constraint' => 100],
            'duration_days'      => ['type' => 'INT', 'unsigned' => true, 'comment' => '0 = lifetime / unlimited'],
            'max_devices'        => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'price'              => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'is_active'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('subscription_id', true);
        $this->forge->createTable('subscriptions', true);

        // -----------------------------------------------------------------
        // licenses — one license per person
        // -----------------------------------------------------------------
        $this->forge->addField([
            'license_id'        => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'license_uuid'      => ['type' => 'VARCHAR', 'constraint' => 36, 'comment' => 'Public license identifier'],
            'person_id'         => ['type' => 'INT', 'unsigned' => true, 'comment' => 'FK to existing person table'],
            'subscription_id'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'activation_code_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'status'            => ['type' => 'ENUM', 'constraint' => ['pending', 'active', 'expired', 'suspended', 'blocked', 'disabled'], 'default' => 'pending'],
            'start_date'        => ['type' => 'DATETIME', 'null' => true],
            'expiry_date'       => ['type' => 'DATETIME', 'null' => true],
            'max_devices'       => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'device_count'      => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'last_verified_at'  => ['type' => 'DATETIME', 'null' => true],
            'signature'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'comment' => 'HMAC signature - anti tampering'],
            'created_by_owner'  => ['type' => 'INT', 'unsigned' => true, 'comment' => 'FK to person - who (the Owner) created this license'],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('license_id', true);
        $this->forge->addUniqueKey('license_uuid');
        $this->forge->addKey('person_id');
        $this->forge->addKey('status');
        $this->forge->createTable('licenses', true);

        // -----------------------------------------------------------------
        // activation_codes — codes the Owner generates
        // -----------------------------------------------------------------
        $this->forge->addField([
            'activation_code_id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'code'                => ['type' => 'VARCHAR', 'constraint' => 64],
            'subscription_id'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'max_uses'            => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'use_count'           => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'max_devices'         => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'duration_days'       => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'comment' => '0 = use subscription default / lifetime'],
            'is_active'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'expires_at'          => ['type' => 'DATETIME', 'null' => true, 'comment' => 'code redemption deadline, not license expiry'],
            'created_by_owner'    => ['type' => 'INT', 'unsigned' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('activation_code_id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('activation_codes', true);

        // -----------------------------------------------------------------
        // license_devices — devices bound to a license
        // -----------------------------------------------------------------
        $this->forge->addField([
            'license_device_id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'license_id'        => ['type' => 'INT', 'unsigned' => true],
            'device_name'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'operating_system'  => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'app_version'       => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'device_hash'       => ['type' => 'VARCHAR', 'constraint' => 128, 'comment' => 'Hash of machine id / browser+session fingerprint'],
            'ip_address'        => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'status'            => ['type' => 'ENUM', 'constraint' => ['active', 'blocked', 'removed'], 'default' => 'active'],
            'last_login_at'     => ['type' => 'DATETIME', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('license_device_id', true);
        $this->forge->addKey('license_id');
        $this->forge->addUniqueKey(['license_id', 'device_hash']);
        $this->forge->createTable('license_devices', true);

        // -----------------------------------------------------------------
        // license_logs — full audit trail
        // -----------------------------------------------------------------
        $this->forge->addField([
            'license_log_id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'license_id'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'person_id'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'event'          => ['type' => 'VARCHAR', 'constraint' => 50, 'comment' => 'activation, renew, login, logout, failed_activation, device_added, device_removed, license_expired, license_renewed'],
            'description'    => ['type' => 'TEXT', 'null' => true],
            'ip_address'     => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('license_log_id', true);
        $this->forge->addKey('license_id');
        $this->forge->addKey('event');
        $this->forge->createTable('license_logs', true);

        // -----------------------------------------------------------------
        // license_history — status / renewal history of a license
        // -----------------------------------------------------------------
        $this->forge->addField([
            'license_history_id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'license_id'          => ['type' => 'INT', 'unsigned' => true],
            'previous_status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'new_status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'previous_expiry'     => ['type' => 'DATETIME', 'null' => true],
            'new_expiry'          => ['type' => 'DATETIME', 'null' => true],
            'changed_by_owner'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'note'                => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('license_history_id', true);
        $this->forge->addKey('license_id');
        $this->forge->createTable('license_history', true);
    }

    public function down(): void
    {
        // Drop only what this migration created - nothing from the base system is touched.
        $this->forge->dropTable('license_history', true);
        $this->forge->dropTable('license_logs', true);
        $this->forge->dropTable('license_devices', true);
        $this->forge->dropTable('activation_codes', true);
        $this->forge->dropTable('licenses', true);
        $this->forge->dropTable('subscriptions', true);
        $this->forge->dropTable('owner_settings', true);
    }
}
