<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */
$factory->define(Ethernet_model::class, function (Faker\Generator $faker) {
    return [
        'name' => $faker->randomElement(['Ethernet', 'USB 10/100/1000 LAN', 'Apple AQC107-AFW']),
        'device_id' => '0x' . $faker->regexify('[0-9a-f]{4}'),
        'BSD_Device_Name' => $faker->randomElement(['en0', 'en1', 'en5']),
        'driver' => $faker->randomElement(['AppleEthernetAquantiaAqtion', 'AppleUSBEthernet']),
        'max_link_speed' => $faker->randomElement([100, 1000, 2500, 10000]),
        'current_link_speed' => $faker->randomElement([null, 100, 1000, 2500]),
        'link_active' => $faker->randomElement([0, 1]),
        'current_media' => $faker->randomElement([null, 'autoselect (1000baseT <full-duplex>)', 'none']),
        'pcie_link_speed' => $faker->randomElement(['5.0 GT/s', '8.0 GT/s', null]),
        'pcie_link_width' => $faker->randomElement(['x1', 'x4', null]),
        'avb_support' => $faker->randomElement(['Yes', 'No', null]),
        'vendor_name' => $faker->randomElement(['Apple Inc.', 'Intel', 'Realtek Semiconductor Corp.', 'Lenovo', 'QinHeng Electronics']),
        'revision_id' => '0x' . $faker->regexify('[0-9a-f]{2}'),
        'subsystem_id' => '0x' . $faker->regexify('[0-9a-f]{4}'),
        'subsystem_vendor_id' => '0x' . $faker->regexify('[0-9a-f]{4}'),
        'vendor_id' => $faker->randomElement(['0x1d6a', '0x8086', '0x10ec', '0x0bda', '0x17ef', '0x1a86']),
        'bus' => $faker->randomElement(['PCI', 'USB']),
        'mac_address' => sprintf('02:%02X:%02X:%02X:%02X:%02X', $faker->numberBetween(0,255), $faker->numberBetween(0,255), $faker->numberBetween(0,255), $faker->numberBetween(0,255), $faker->numberBetween(0,255)),
        'product_name' => $faker->randomElement(['USB 10/100/1000 LAN', 'Apple Ethernet Adapter', 'Anker USB-C to Ethernet', 'Belkin USB-C LAN']),
        'product_id' => '0x' . $faker->regexify('[0-9a-f]{4}'),
        'usb_device_speed' => $faker->randomElement(['5 Gb/s', '480 Mb/s', null]),
        'device_type' => $faker->randomElement(['Ethernet Controller', 'USB Ethernet']),
    ];
});
