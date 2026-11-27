<?php

return [
  /*
  |===============================================
  | ethernet
  |===============================================
  |
  | Include USB Ethernet adapters (dongles/docks).
  | Set ethernet_include_usb to false to keep only
  | PCI/built-in adapters when processing uploads.
  |
  */

  'ethernet_include_usb' => env('ETHERNET_INCLUDE_USB', true),
];
