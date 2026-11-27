<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * Drop low-value secondary indexes on ethernet; keep filters/widgets useful ones.
 */
class EthernetTrimIndexes extends Migration
{
    private $tableName = 'ethernet';

    /** Indexes to remove (Laravel default names: ethernet_{column}_index) */
    private $dropIndexes = [
        'ethernet_device_id_index',
        'ethernet_bsd_device_name_index',
        'ethernet_driver_index',
        'ethernet_pcie_link_width_index',
        'ethernet_pcie_link_speed_index',
        'ethernet_product_name_index',
        'ethernet_revision_id_index',
        'ethernet_avb_support_index',
        'ethernet_subsystem_id_index',
        'ethernet_subsystem_vendor_id_index',
        'ethernet_vendor_id_index',
        'ethernet_usb_device_speed_index',
        'ethernet_product_id_index',
        'ethernet_device_type_index',
    ];

    public function up()
    {
        $capsule = new Capsule();
        if (!$capsule::schema()->hasTable($this->tableName)) {
            return;
        }

        foreach ($this->dropIndexes as $index) {
            if (!$this->indexExists($capsule, $index)) {
                continue;
            }
            $capsule::schema()->table($this->tableName, function (Blueprint $table) use ($index) {
                $table->dropIndex($index);
            });
        }
    }

    public function down()
    {
        $capsule = new Capsule();
        if (!$capsule::schema()->hasTable($this->tableName)) {
            return;
        }

        $restore = [
            'ethernet_device_id_index' => 'device_id',
            'ethernet_bsd_device_name_index' => 'BSD_Device_Name',
            'ethernet_driver_index' => 'driver',
            'ethernet_pcie_link_width_index' => 'pcie_link_width',
            'ethernet_pcie_link_speed_index' => 'pcie_link_speed',
            'ethernet_product_name_index' => 'product_name',
            'ethernet_revision_id_index' => 'revision_id',
            'ethernet_avb_support_index' => 'avb_support',
            'ethernet_subsystem_id_index' => 'subsystem_id',
            'ethernet_subsystem_vendor_id_index' => 'subsystem_vendor_id',
            'ethernet_vendor_id_index' => 'vendor_id',
            'ethernet_usb_device_speed_index' => 'usb_device_speed',
            'ethernet_product_id_index' => 'product_id',
            'ethernet_device_type_index' => 'device_type',
        ];

        foreach ($restore as $index => $column) {
            if ($this->indexExists($capsule, $index)) {
                continue;
            }
            $capsule::schema()->table($this->tableName, function (Blueprint $table) use ($index, $column) {
                $table->index($column, $index);
            });
        }
    }

    private function indexExists($capsule, $index)
    {
        $conn = $capsule::connection();
        $driver = $conn->getDriverName();
        if ($driver === 'sqlite') {
            $rows = $conn->select(
                'SELECT 1 AS present FROM sqlite_master WHERE type = ? AND name = ?',
                ['index', $index]
            );
            return !empty($rows);
        }
        $table = $conn->getTablePrefix() . $this->tableName;
        $rows = $conn->select(
            'SELECT 1 AS present FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? LIMIT 1',
            [$table, $index]
        );
        return !empty($rows);
    }
}
