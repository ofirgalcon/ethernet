<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * Store link speeds as integer Mbps; add live link columns.
 * Converts legacy text max_link_speed values (e.g. "1 Gb/s") in place.
 * Old clients that still upload text speeds are handled in Ethernet_model::process().
 */
class EthernetLinkSpeedMbps extends Migration
{
    private $tableName = 'ethernet';

    public function up()
    {
        $capsule = new Capsule();
        if (!$capsule::schema()->hasTable($this->tableName)) {
            return;
        }

        $capsule::schema()->table($this->tableName, function (Blueprint $table) use ($capsule) {
            if (!$capsule::schema()->hasColumn($this->tableName, 'link_active')) {
                $table->integer('link_active')->nullable();
            }
            if (!$capsule::schema()->hasColumn($this->tableName, 'current_link_speed')) {
                $table->integer('current_link_speed')->nullable();
            }
            if (!$capsule::schema()->hasColumn($this->tableName, 'current_media')) {
                $table->string('current_media')->nullable();
            }
            if (!$capsule::schema()->hasColumn($this->tableName, 'max_link_speed_mbps')) {
                $table->integer('max_link_speed_mbps')->nullable();
            }
        });

        $conn = $capsule::connection();
        $rows = $conn->table($this->tableName)->select('id', 'max_link_speed')->get();
        foreach ($rows as $row) {
            $conn->table($this->tableName)->where('id', $row->id)->update([
                'max_link_speed_mbps' => $this->parseSpeedToMbps($row->max_link_speed),
            ]);
        }

        // Replace string max_link_speed with integer column (no renameColumn dependency)
        if ($this->indexExists($capsule, 'ethernet_max_link_speed_index')) {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->dropIndex('ethernet_max_link_speed_index');
            });
        }

        if ($capsule::schema()->hasColumn($this->tableName, 'max_link_speed')) {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->dropColumn('max_link_speed');
            });
        }

        if (!$capsule::schema()->hasColumn($this->tableName, 'max_link_speed')) {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->integer('max_link_speed')->nullable();
            });
        }

        $conn->table($this->tableName)->orderBy('id')->chunk(500, function ($chunk) use ($conn) {
            foreach ($chunk as $row) {
                $conn->table($this->tableName)->where('id', $row->id)->update([
                    'max_link_speed' => $row->max_link_speed_mbps,
                ]);
            }
        });

        if ($capsule::schema()->hasColumn($this->tableName, 'max_link_speed_mbps')) {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->dropColumn('max_link_speed_mbps');
            });
        }

        if (!$this->indexExists($capsule, 'ethernet_max_link_speed_index')) {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->index('max_link_speed', 'ethernet_max_link_speed_index');
            });
        }
        if (!$this->indexExists($capsule, 'ethernet_link_active_index')) {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->index('link_active', 'ethernet_link_active_index');
            });
        }
        if (!$this->indexExists($capsule, 'ethernet_current_link_speed_index')) {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->index('current_link_speed', 'ethernet_current_link_speed_index');
            });
        }
    }

    public function down()
    {
        $capsule = new Capsule();
        if (!$capsule::schema()->hasTable($this->tableName)) {
            return;
        }

        $conn = $capsule::connection();

        if (!$capsule::schema()->hasColumn($this->tableName, 'max_link_speed_text')) {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->string('max_link_speed_text')->nullable();
            });
        }

        $rows = $conn->table($this->tableName)->select('id', 'max_link_speed')->get();
        foreach ($rows as $row) {
            $conn->table($this->tableName)->where('id', $row->id)->update([
                'max_link_speed_text' => $this->formatMbpsLabel($row->max_link_speed),
            ]);
        }

        foreach (['ethernet_max_link_speed_index', 'ethernet_link_active_index', 'ethernet_current_link_speed_index'] as $index) {
            if ($this->indexExists($capsule, $index)) {
                $capsule::schema()->table($this->tableName, function (Blueprint $table) use ($index) {
                    $table->dropIndex($index);
                });
            }
        }

        $capsule::schema()->table($this->tableName, function (Blueprint $table) use ($capsule) {
            if ($capsule::schema()->hasColumn($this->tableName, 'max_link_speed')) {
                $table->dropColumn('max_link_speed');
            }
            if ($capsule::schema()->hasColumn($this->tableName, 'link_active')) {
                $table->dropColumn('link_active');
            }
            if ($capsule::schema()->hasColumn($this->tableName, 'current_link_speed')) {
                $table->dropColumn('current_link_speed');
            }
            if ($capsule::schema()->hasColumn($this->tableName, 'current_media')) {
                $table->dropColumn('current_media');
            }
        });

        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->string('max_link_speed')->nullable();
        });

        $conn->table($this->tableName)->orderBy('id')->chunk(500, function ($chunk) use ($conn) {
            foreach ($chunk as $row) {
                $conn->table($this->tableName)->where('id', $row->id)->update([
                    'max_link_speed' => $row->max_link_speed_text,
                ]);
            }
        });

        if ($capsule::schema()->hasColumn($this->tableName, 'max_link_speed_text')) {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->dropColumn('max_link_speed_text');
            });
        }

        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->index('max_link_speed', 'ethernet_max_link_speed_index');
        });
    }

    /**
     * @param mixed $value
     * @return int|null
     */
    private function parseSpeedToMbps($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_int($value) || is_float($value)) {
            return (int) $value;
        }
        $string = trim((string) $value);
        if ($string === '') {
            return null;
        }
        if (preg_match('/ethernet_speed_(\d+)/i', $string, $m)) {
            return (int) $m[1];
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*Gb\/?s$/i', $string, $m)) {
            return (int) round(((float) $m[1]) * 1000);
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*Mb\/?s$/i', $string, $m)) {
            return (int) round((float) $m[1]);
        }
        if (preg_match('/^\d+$/', $string)) {
            return (int) $string;
        }
        if (preg_match('/\d+/', $string, $m)) {
            return (int) $m[0];
        }
        return null;
    }

    /**
     * @param mixed $mbps
     * @return string|null
     */
    private function formatMbpsLabel($mbps)
    {
        if ($mbps === null || $mbps === '') {
            return null;
        }
        $mbps = (float) $mbps;
        if ($mbps >= 1000) {
            $gb = $mbps / 1000.0;
            if (floor($gb) == $gb) {
                return sprintf('%g Gb/s', $gb);
            }
            return sprintf('%.1f Gb/s', $gb);
        }
        return ((int) $mbps) . ' Mb/s';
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
