<?php
declare(strict_types=1);

return [
    'name' => 'Sistem Kasir Ipah Kids',
    'store_name' => 'TOKO PAKAIAN IPAH KIDS',
    'store_address' => 'Jl. Raya Pasar Baru No. 42, Bandung',
    'store_phone' => 'Telp: 0812-3456-7890',
    'timezone' => 'Asia/Jakarta',
    'bank_transfer' => [
        'bank' => getenv('TRANSFER_BANK') ?: '',
        'account' => getenv('TRANSFER_ACCOUNT') ?: '',
        'holder' => getenv('TRANSFER_HOLDER') ?: '',
    ],
    'printer' => [
        // 'file' menyimpan payload biner ESC/POS ke storage/printer_spool/ untuk simulasi/audit,
        // 'network' mengirim ke IP:Port printer thermal (mis. 192.168.1.100:9100),
        // 'windows_share' mengirim ke share printer Windows (mis. \\localhost\POS58).
        'driver' => getenv('PRINTER_DRIVER') ?: 'file',
        'host' => getenv('PRINTER_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('PRINTER_PORT') ?: 9100),
        'share' => getenv('PRINTER_SHARE') ?: '',
    ],
];
