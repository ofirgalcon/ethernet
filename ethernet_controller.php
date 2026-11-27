<?php

/**
 * Ethernet module class
 *
 * @package munkireport
 * @author ofirgalcon
 **/
class Ethernet_controller extends Module_controller
{

	/*** Protect methods with auth! ****/
	function __construct()
	{
		// Store module path
		$this->module_path = dirname(__FILE__);
	}

	/**
	 * Default method
	 * @author avb
	 *
	 **/
	function index()
	{
		echo "You've loaded the ethernet module!";
	}

	/**
	 * Get Ethernet device names for widget
	 *
	 * @return void
	 * @author ofirgalcon
	 **/
	public function get_ethernet_devices()
	{
		$queryobj = new Ethernet_model;
		jsonView($queryobj->get_ethernet_devices());
	}

	/**
	 * Get Ethernet speeds for widget
	 *
	 * @return void
	 * @author ofirgalcon
	 **/
	public function get_ethernet_speed()
	{
		$queryobj = new Ethernet_model;
		jsonView($queryobj->get_ethernet_speed());
	}

	/**
	 * Retrieve data in json format
	 *
	 * @return void
	 * @author tuxudo
	 **/
	public function get_data($serial_number = '')
	{
		// Sanitize input - fix regex pattern and validate
		$serial_number = preg_replace("/[^A-Za-z0-9_\-]+/", '', $serial_number);

		if (empty($serial_number)) {
			jsonView([]);
			return;
		}

		// Use parameterized query to prevent SQL injection
		$sql = "SELECT name, BSD_Device_Name, driver, max_link_speed, current_link_speed, link_active, current_media,
						pcie_link_speed, pcie_link_width, avb_support,
						device_id, revision_id, subsystem_id, subsystem_vendor_id, vendor_id, bus, mac_address,
						product_name, product_id, usb_device_speed, vendor_name, device_type
						FROM ethernet
						WHERE serial_number = ?";

		$queryobj = new Ethernet_model();
		jsonView($queryobj->query($sql, [$serial_number]));
	}

} // End class Ethernet_controller
