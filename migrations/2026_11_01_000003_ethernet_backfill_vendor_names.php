<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * Backfill ethernet.vendor_name from vendor_id using the usb.ids / pci.ids map.
 * Existing rows keep hex names until clients re-upload; this fixes them in place.
 */
class EthernetBackfillVendorNames extends Migration
{
    private $tableName = 'ethernet';

    /** Same map as Ethernet_model (keep in sync when adding IDs). */
    private $vendorMap = [
        '0x8086' => 'Intel',
        '0x14e4' => 'Broadcom',
        '0x1d6a' => 'Apple Inc.',
        '0x1022' => 'AMD',
        '0x1002' => 'ATI (AMD)',
        '0x1b21' => 'ASMedia Technology',
        '0x1af4' => 'Red Hat',
        '0x8087' => 'Intel',
        '0x10de' => 'NVIDIA',
        '0x5143' => 'Qualcomm Atheros',
        '0x10ec' => 'Realtek Semiconductor Corp.',
        '0x0bda' => 'Realtek Semiconductor Corp.',
        '0x17ef' => 'Lenovo',
        '0x1a86' => 'QinHeng Electronics',
        '0x13b5' => 'Conexant Systems',
        '0x1131' => 'SiS',
        '0x168c' => 'Atheros Communications',
    ];

    public function up()
    {
        $capsule = new Capsule();
        if (!$capsule::schema()->hasTable($this->tableName)) {
            return;
        }
        if (!$capsule::schema()->hasColumn($this->tableName, 'vendor_id')) {
            return;
        }
        if (!$capsule::schema()->hasColumn($this->tableName, 'vendor_name')) {
            return;
        }

        $conn = $capsule::connection();
        foreach ($this->vendorMap as $vendorId => $vendorName) {
            // Match any casing of the hex id; also fix rows where name is still the hex
            $conn->table($this->tableName)
                ->whereRaw('LOWER(vendor_id) = ?', [strtolower($vendorId)])
                ->where(function ($q) use ($vendorId, $vendorName) {
                    $q->whereNull('vendor_name')
                        ->orWhere('vendor_name', '')
                        ->orWhereRaw('LOWER(vendor_name) = ?', [strtolower($vendorId)])
                        ->orWhere('vendor_name', '!=', $vendorName);
                })
                ->update([
                    'vendor_name' => $vendorName,
                    'vendor_id' => strtolower($vendorId),
                ]);
        }
    }

    public function down()
    {
        // Non-destructive: names are an enrichment; do not revert to hex.
    }
}
