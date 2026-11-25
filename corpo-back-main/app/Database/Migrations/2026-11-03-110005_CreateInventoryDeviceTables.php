<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInventoryDeviceTables extends Migration
{
    public function up(): void
    {
        // 1. inventory.device
        $this->db->query('
            CREATE TABLE IF NOT EXISTS inventory.device (
                uuid UUID NOT NULL PRIMARY KEY,
                model VARCHAR(255),
                name VARCHAR(255) NOT NULL,
                date_register DATE NOT NULL DEFAULT CURRENT_DATE,
                status VARCHAR(255),
                government_property VARCHAR(255) UNIQUE,
                serial_number VARCHAR(255) UNIQUE,
                observation TEXT,
                created_at DATE NOT NULL DEFAULT CURRENT_DATE,
                updated_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
                deleted_at TIMESTAMP WITH TIME ZONE,
                brand_fk UUID,
                category_fk UUID NOT NULL,
                coordination_fk UUID NOT NULL,
                CONSTRAINT fk_device_brand FOREIGN KEY (brand_fk)
                    REFERENCES inventory.brand(uuid) ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT fk_device_category FOREIGN KEY (category_fk)
                    REFERENCES inventory.category(uuid) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_device_coordination FOREIGN KEY (coordination_fk)
                    REFERENCES organization.coordination(uuid) ON DELETE RESTRICT ON UPDATE CASCADE
            );
        ');

        // 2. inventory.device_detail
        $this->db->query('
            CREATE TABLE IF NOT EXISTS inventory.device_detail (
                uuid UUID NOT NULL PRIMARY KEY,
                processor VARCHAR(255),
                memory_ram VARCHAR(255),
                storage_size VARCHAR(255),
                ip_address VARCHAR(255),
                mac_ethernet VARCHAR(255),
                mac_wifi VARCHAR(255),
                input_port VARCHAR(255),
                input_video VARCHAR(255),
                device_fk UUID NOT NULL UNIQUE,
                CONSTRAINT fk_device_detail_device FOREIGN KEY (device_fk)
                    REFERENCES inventory.device(uuid) ON DELETE CASCADE ON UPDATE CASCADE
            );
        ');
    }

    public function down(): void
    {
        $this->db->query('DROP TABLE IF EXISTS inventory.device_detail CASCADE;');
        $this->db->query('DROP TABLE IF EXISTS inventory.device CASCADE;');
    }
}
