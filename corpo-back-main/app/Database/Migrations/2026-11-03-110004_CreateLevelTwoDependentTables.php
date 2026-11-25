<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLevelTwoDependentTables extends Migration
{
    public function up(): void
    {
        // 1. organization.coordination
        $this->db->query('
            CREATE TABLE IF NOT EXISTS organization.coordination (
                uuid UUID NOT NULL PRIMARY KEY,
                name VARCHAR(255) NOT NULL UNIQUE,
                created_at DATE NOT NULL DEFAULT CURRENT_DATE,
                updated_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
                deleted_at TIMESTAMP WITH TIME ZONE,
                department_fk UUID NOT NULL,
                CONSTRAINT fk_coordination_department FOREIGN KEY (department_fk)
                    REFERENCES organization.department(uuid) ON DELETE RESTRICT ON UPDATE CASCADE
            );
        ');

        // 2. security.preference
        $this->db->query('
            CREATE TABLE IF NOT EXISTS security.preference (
                uuid UUID NOT NULL PRIMARY KEY,
                layout_type VARCHAR(255) NOT NULL,
                theme_color VARCHAR(255) NOT NULL,
                app_user_fk UUID NOT NULL UNIQUE,
                CONSTRAINT fk_preference_user FOREIGN KEY (app_user_fk)
                    REFERENCES security.app_user(uuid) ON DELETE CASCADE ON UPDATE CASCADE
            );
        ');

        // 3. security.user_audit
        $this->db->query('
            CREATE TABLE IF NOT EXISTS security.user_audit (
                uuid UUID NOT NULL PRIMARY KEY,
                action VARCHAR(255) NOT NULL,
                method VARCHAR(255) NOT NULL,
                ip_address VARCHAR(255) NOT NULL,
                http_status VARCHAR(255) NOT NULL,
                table_name VARCHAR(255) NOT NULL,
                path VARCHAR(255) NOT NULL,
                created_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
                app_user_fk UUID NOT NULL,
                CONSTRAINT fk_user_audit_user FOREIGN KEY (app_user_fk)
                    REFERENCES security.app_user(uuid) ON DELETE CASCADE ON UPDATE CASCADE
            );
            COMMENT ON TABLE security.user_audit IS \'user_audit -- Solo lectura y escritura\';
        ');
    }

    public function down(): void
    {
        $this->db->query('DROP TABLE IF EXISTS security.user_audit CASCADE;');
        $this->db->query('DROP TABLE IF EXISTS security.preference CASCADE;');
        $this->db->query('DROP TABLE IF EXISTS organization.coordination CASCADE;');
    }
}
