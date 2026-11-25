<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSchemas extends Migration
{
    public function up(): void
    {
        $this->db->query('CREATE SCHEMA IF NOT EXISTS organization;');
        $this->db->query('CREATE SCHEMA IF NOT EXISTS security;');
        $this->db->query('CREATE SCHEMA IF NOT EXISTS inventory;');
    }

    public function down(): void
    {
        $this->db->query('DROP SCHEMA IF EXISTS inventory CASCADE;');
        $this->db->query('DROP SCHEMA IF EXISTS security CASCADE;');
        $this->db->query('DROP SCHEMA IF EXISTS organization CASCADE;');
    }
}
