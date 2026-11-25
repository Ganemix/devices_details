<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLevelOneDependentTables extends Migration
{
    public function up(): void
    {
        // 1. organization.department
        $this->db->query('
            CREATE TABLE IF NOT EXISTS organization.department (
                uuid UUID NOT NULL PRIMARY KEY,
                name VARCHAR(255) NOT NULL UNIQUE,
                created_at DATE NOT NULL DEFAULT CURRENT_DATE,
                updated_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
                deleted_at TIMESTAMP WITH TIME ZONE,
                module_fk UUID NOT NULL,
                CONSTRAINT fk_department_module FOREIGN KEY (module_fk)
                    REFERENCES organization.module(uuid) ON DELETE RESTRICT ON UPDATE CASCADE
            );
        ');

        // 2. security.permission
        $this->db->query('
            CREATE TABLE IF NOT EXISTS security.permission (
                id SERIAL PRIMARY KEY,
                "create" BOOLEAN NOT NULL DEFAULT FALSE,
                update BOOLEAN NOT NULL DEFAULT FALSE,
                delete BOOLEAN NOT NULL DEFAULT FALSE,
                rol_fk UUID NOT NULL UNIQUE,
                CONSTRAINT fk_permission_rol FOREIGN KEY (rol_fk)
                    REFERENCES security.rol(uuid) ON DELETE CASCADE ON UPDATE CASCADE
            );
        ');

        // 3. security.app_user
        $this->db->query('
            CREATE TABLE IF NOT EXISTS security.app_user (
                uuid UUID NOT NULL PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                email VARCHAR(255) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                created_at DATE NOT NULL DEFAULT CURRENT_DATE,
                updated_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
                deleted_at TIMESTAMP WITH TIME ZONE,
                fk_rol UUID NOT NULL,
                CONSTRAINT fk_user_rol FOREIGN KEY (fk_rol)
                    REFERENCES security.rol(uuid) ON DELETE RESTRICT ON UPDATE CASCADE
            );
        ');
    }

    public function down(): void
    {
        $this->db->query('DROP TABLE IF EXISTS security.app_user CASCADE;');
        $this->db->query('DROP TABLE IF EXISTS security.permission CASCADE;');
        $this->db->query('DROP TABLE IF EXISTS organization.department CASCADE;');
    }
}
