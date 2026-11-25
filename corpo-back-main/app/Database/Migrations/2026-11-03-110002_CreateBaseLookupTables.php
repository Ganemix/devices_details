<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBaseLookupTables extends Migration
{
    public function up(): void
    {
        // 1. organization.module
        $this->db->query('
            CREATE TABLE IF NOT EXISTS organization.module (
                uuid UUID NOT NULL PRIMARY KEY,
                name VARCHAR(255) NOT NULL UNIQUE,
                created_at DATE NOT NULL DEFAULT CURRENT_DATE,
                updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
                deleted_at TIMESTAMP WITH TIME ZONE
            );
        ');

        // 2. security.rol
        $this->db->query('
            CREATE TABLE IF NOT EXISTS security.rol (
                uuid UUID NOT NULL PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                created_at DATE NOT NULL DEFAULT CURRENT_DATE,
                updated_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
                deleted_at TIMESTAMP WITH TIME ZONE
            );
            COMMENT ON TABLE security.rol IS \'rol -- solo lectura\';
        ');

        // 3. inventory.brand
        $this->db->query('
            CREATE TABLE IF NOT EXISTS inventory.brand (
                uuid UUID NOT NULL PRIMARY KEY,
                name VARCHAR(255) NOT NULL UNIQUE,
                created_at DATE NOT NULL DEFAULT CURRENT_DATE,
                updated_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
                deleted_at TIMESTAMP WITH TIME ZONE
            );
        ');

        // 4. inventory.category
        $this->db->query('
            CREATE TABLE IF NOT EXISTS inventory.category (
                uuid UUID NOT NULL PRIMARY KEY,
                name VARCHAR(255) NOT NULL UNIQUE,
                created_at DATE NOT NULL DEFAULT CURRENT_DATE,
                updated_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
                deleted_at TIMESTAMP WITH TIME ZONE
            );
        ');
    }

    public function down(): void
    {
        $this->db->query('DROP TABLE IF EXISTS inventory.category CASCADE;');
        $this->db->query('DROP TABLE IF EXISTS inventory.brand CASCADE;');
        $this->db->query('DROP TABLE IF EXISTS security.rol CASCADE;');
        $this->db->query('DROP TABLE IF EXISTS organization.module CASCADE;');
    }
}
