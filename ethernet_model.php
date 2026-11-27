<?php

use CFPropertyList\CFPropertyList;

class Ethernet_model extends \Model {

	/**
	 * Vendor ID → name from usb.ids / pci.ids (linux-usb.org / pci-ids.ucw.cz).
	 * Server-side so the fleet stays consistent without client redeploys.
	 */
	private static $vendor_map = array(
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
		'0x0bda' => 'Realtek Semiconductor Corp.', // usb.ids
		'0x17ef' => 'Lenovo', // usb.ids
		'0x1a86' => 'QinHeng Electronics', // usb.ids
		'0x13b5' => 'Conexant Systems',
		'0x1131' => 'SiS',
		'0x168c' => 'Atheros Communications',
	);

	function __construct($serial='')
	{
		parent::__construct('id', 'ethernet'); // Primary key, tablename
		configAppendFile(__DIR__ . '/config.php');
		$this->rs['id'] = '';
		$this->rs['serial_number'] = $serial;
		$this->rs['name'] = '';
		$this->rs['device_id'] = '';
		$this->rs['BSD_Device_Name'] = '';
		$this->rs['driver'] = '';
		$this->rs['max_link_speed'] = ''; // integer Mbps (legacy text accepted in process())
		$this->rs['current_link_speed'] = ''; // integer Mbps
		$this->rs['link_active'] = ''; // 1/0
		$this->rs['current_media'] = '';
		$this->rs['pcie_link_speed'] = '';
		$this->rs['pcie_link_width'] = '';
		$this->rs['avb_support'] = '';
		$this->rs['vendor_name'] = '';
		$this->rs['revision_id'] = '';
		$this->rs['subsystem_id'] = '';
		$this->rs['subsystem_vendor_id'] = '';
		$this->rs['vendor_id'] = '';
		$this->rs['bus'] = '';
		$this->rs['mac_address'] = '';
		$this->rs['product_name'] = '';
		$this->rs['product_id'] = '';
		$this->rs['usb_device_speed'] = '';
		$this->rs['device_type'] = '';

		if ($serial) {
			$this->retrieve_record($serial);
		}

		$this->serial_number = $serial;
	}

// ------------------------------------------------------------------------

	/**
	 * Format Mbps integer for display (e.g. 1000 → "1 Gb/s").
	 *
	 * @param mixed $mbps
	 * @return string
	 */
	public static function format_mbps($mbps)
	{
		if ($mbps === null || $mbps === '') {
			return '';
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

	/**
	 * Parse Mbps from int or legacy text ("1 Gb/s", "ethernet_speed_1000", "1000").
	 *
	 * @param mixed $value
	 * @return int|null
	 */
	public static function parse_speed_to_mbps($value)
	{
		if ($value === null || $value === '') {
			return null;
		}
		if (is_bool($value)) {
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
	* Get Ethernet device names for widget
	*
	**/
	public function get_ethernet_devices()
	{
		$out = array();
		$sql = "SELECT COUNT(CASE WHEN name <> '' AND name IS NOT NULL THEN 1 END) AS count, name
			FROM ethernet
			LEFT JOIN reportdata USING (serial_number)
			".get_machine_group_filter()."
			GROUP BY name
			ORDER BY count DESC";

		foreach ($this->query($sql) as $obj) {
			if ("$obj->count" !== "0") {
				$obj->name = $obj->name ? $obj->name : 'Unknown';
				$out[] = $obj;
			}
		}
		return $out;
	}

	/**
	* Get Ethernet speeds for widget
	*
	* Returns max_link_speed as integer Mbps (listing hash filter) plus
	* max_link_speed_label for display in the custom speed widget.
	**/
	public function get_ethernet_speed()
	{
		$out = array();
		$sql = "SELECT COUNT(CASE WHEN max_link_speed IS NOT NULL THEN 1 END) AS count, max_link_speed
			FROM ethernet
			LEFT JOIN reportdata USING (serial_number)
			".get_machine_group_filter()."
			GROUP BY max_link_speed
			ORDER BY max_link_speed ASC";

		foreach ($this->query($sql) as $obj) {
			if ("$obj->count" !== "0") {
				if ($obj->max_link_speed === null || $obj->max_link_speed === '') {
					$obj->max_link_speed = 'Unknown';
					$obj->max_link_speed_label = 'Unknown';
				} else {
					$obj->max_link_speed_label = self::format_mbps($obj->max_link_speed);
				}
				$out[] = $obj;
			}
		}
		return $out;
	}

	/**
	* Process data sent by postflight
	*
	* Accepts new clients (integer Mbps + live link) and legacy clients
	* that still upload text speeds like "1 Gb/s".
	*
	* @param string data
	* @author ofirgalcon
	**/
	function process($plist)
	{
		if ( ! $plist){
			throw new Exception("Error Processing Request: No property list found", 1);
		}

		$parser = new CFPropertyList();
		$parser->parse($plist, CFPropertyList::FORMAT_XML);
		$myList = $parser->toArray();

		if ( ! is_array($myList)) {
			// Malformed payload: clear previous rows so stale data cannot linger
			$this->deleteWhere('serial_number=?', $this->serial_number);
			return;
		}

		// Old clients wrote {} for no hardware; treat as empty list
		if ($myList === array()) {
			$this->deleteWhere('serial_number=?', $this->serial_number);
			return;
		}

		// Single-device dict or empty associative payload
		if ( ! array_key_exists(0, $myList)) {
			if (array_key_exists('name', $myList)) {
				$myList = array($myList);
			} else {
				$this->deleteWhere('serial_number=?', $this->serial_number);
				return;
			}
		}

		$include_usb = conf('ethernet_include_usb', true);
		$devices = array();

		foreach ($myList as $device) {
			if ( ! is_array($device) || empty($device['name'])) {
				continue;
			}

			$bus = isset($device['bus']) ? (string) $device['bus'] : '';
			if ( ! $include_usb && strcasecmp($bus, 'USB') === 0) {
				continue;
			}

			$sanitized = $this->sanitize_device($device);
			if ($sanitized !== null) {
				$devices[] = $sanitized;
			}
		}

		$this->deleteWhere('serial_number=?', $this->serial_number);

		foreach ($devices as $device) {
			foreach ($this->rs as $key => $value) {
				if ($key === 'serial_number') {
					continue;
				}
				if ($key === 'id') {
					$this->rs[$key] = '';
					continue;
				}
				$this->rs[$key] = array_key_exists($key, $device) ? $device[$key] : null;
			}

			$this->id = '';
			$this->save();
		}
	}

	/**
	 * Sanitize one client-uploaded Ethernet device row.
	 *
	 * @param array $device
	 * @return array|null
	 */
	private function sanitize_device($device)
	{
		$name = $this->clip($device['name'], 255);
		if ($name === '') {
			return null;
		}

		$link_active = null;
		if (array_key_exists('link_active', $device) && $device['link_active'] !== '' && $device['link_active'] !== null) {
			$link_active = ((int) $device['link_active']) ? 1 : 0;
		}

		$vendor_id = $this->clip_hex_id(isset($device['vendor_id']) ? $device['vendor_id'] : null);
		$vendor_name = $this->clip(isset($device['vendor_name']) ? $device['vendor_name'] : null, 255);
		$vendor_name = $this->resolve_vendor_name($vendor_id, $vendor_name);

		$out = array(
			'name' => $name,
			'device_id' => $this->clip_hex_id(isset($device['device_id']) ? $device['device_id'] : null),
			'BSD_Device_Name' => $this->clip(isset($device['BSD_Device_Name']) ? $device['BSD_Device_Name'] : null, 64),
			'driver' => $this->clip(isset($device['driver']) ? $device['driver'] : null, 255),
			'max_link_speed' => self::parse_speed_to_mbps(isset($device['max_link_speed']) ? $device['max_link_speed'] : null),
			'current_link_speed' => self::parse_speed_to_mbps(isset($device['current_link_speed']) ? $device['current_link_speed'] : null),
			'link_active' => $link_active,
			'current_media' => $this->clip(isset($device['current_media']) ? $device['current_media'] : null, 255),
			'pcie_link_speed' => $this->clip(isset($device['pcie_link_speed']) ? $device['pcie_link_speed'] : null, 64),
			'pcie_link_width' => $this->clip(isset($device['pcie_link_width']) ? $device['pcie_link_width'] : null, 64),
			'avb_support' => $this->clip(isset($device['avb_support']) ? $device['avb_support'] : null, 64),
			'vendor_name' => $vendor_name,
			'revision_id' => $this->clip_hex_id(isset($device['revision_id']) ? $device['revision_id'] : null),
			'subsystem_id' => $this->clip_hex_id(isset($device['subsystem_id']) ? $device['subsystem_id'] : null),
			'subsystem_vendor_id' => $this->clip_hex_id(isset($device['subsystem_vendor_id']) ? $device['subsystem_vendor_id'] : null),
			'vendor_id' => $vendor_id,
			'bus' => $this->clip(isset($device['bus']) ? $device['bus'] : null, 64),
			'mac_address' => $this->sanitize_mac(isset($device['mac_address']) ? $device['mac_address'] : null),
			'product_name' => $this->clip(isset($device['product_name']) ? $device['product_name'] : null, 255),
			'product_id' => $this->clip_hex_id(isset($device['product_id']) ? $device['product_id'] : null),
			'usb_device_speed' => $this->clip(isset($device['usb_device_speed']) ? $device['usb_device_speed'] : null, 64),
			'device_type' => $this->clip(isset($device['device_type']) ? $device['device_type'] : null, 255),
		);

		if ($out['product_name'] === null || $out['product_name'] === '') {
			$out['product_name'] = $name;
		}

		foreach ($out as $key => $value) {
			if ($value === '') {
				$out[$key] = null;
			}
		}

		return $out;
	}

	/**
	 * @param mixed $value
	 * @param int $limit
	 * @return string|null
	 */
	private function clip($value, $limit)
	{
		if ($value === null) {
			return null;
		}
		$value = trim(preg_replace('/\s+/', ' ', (string) $value));
		if ($value === '') {
			return null;
		}
		if (function_exists('mb_substr')) {
			return mb_substr($value, 0, $limit);
		}
		return substr($value, 0, $limit);
	}

	/**
	 * Resolve vendor_name from vendor_id map when known.
	 * Keeps System Profiler / client names for unknown IDs unless they are bare hex.
	 *
	 * @param string|null $vendor_id
	 * @param string|null $vendor_name
	 * @return string|null
	 */
	private function resolve_vendor_name($vendor_id, $vendor_name)
	{
		if ($vendor_id !== null && isset(self::$vendor_map[$vendor_id])) {
			return self::$vendor_map[$vendor_id];
		}
		if ($vendor_name === null || $vendor_name === '') {
			return null;
		}
		// Drop leftover hex ids stored as the name by older clients
		if (preg_match('/^0x[0-9a-f]{1,8}$/i', $vendor_name)) {
			return null;
		}
		return $vendor_name;
	}

	/**
	 * Accept hex-ish IDs such as 0x1533; otherwise clip as plain text.
	 *
	 * @param mixed $value
	 * @return string|null
	 */
	private function clip_hex_id($value)
	{
		if ($value === null || $value === '') {
			return null;
		}
		$value = trim((string) $value);
		if (preg_match('/^0x[0-9A-Fa-f]{1,8}$/', $value)) {
			return strtolower($value);
		}
		return $this->clip($value, 64);
	}

	/**
	 * @param mixed $value
	 * @return string|null
	 */
	private function sanitize_mac($value)
	{
		if ($value === null || $value === '') {
			return null;
		}
		$value = strtoupper(trim((string) $value));
		if (preg_match('/^([0-9A-F]{2}[:-]){5}[0-9A-F]{2}$/', $value)) {
			return str_replace('-', ':', $value);
		}
		if (preg_match('/^[0-9A-F]{12}$/', $value)) {
			return implode(':', str_split($value, 2));
		}
		if (preg_match('/^(YES|NO|TRUE|FALSE|1|0)$/i', $value)) {
			return null;
		}
		return $this->clip($value, 64);
	}
}
