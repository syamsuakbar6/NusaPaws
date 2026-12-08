<?php

return [
    'methods' => [
        'transfer_bank' => [
            'label' => 'Transfer Bank',
            'channels' => [
                'BCA' => [
                    'label' => 'Bank BCA',
                    'account_number' => '1234567890',
                    'account_name' => 'NusaPaws Pet Shop',
                    'instructions' => 'Transfer sesuai nominal tagihan ke rekening BCA di atas, lalu unggah foto bukti transfer.',
                    'qr_image' => null,
                ],
                'Mandiri' => [
                    'label' => 'Bank Mandiri',
                    'account_number' => '1400098765432',
                    'account_name' => 'NusaPaws Pet Shop',
                    'instructions' => 'Transfer sesuai nominal tagihan ke rekening Mandiri di atas, lalu unggah foto bukti transfer.',
                    'qr_image' => null,
                ],
                'BRI' => [
                    'label' => 'Bank BRI',
                    'account_number' => '002101001234567',
                    'account_name' => 'NusaPaws Pet Shop',
                    'instructions' => 'Transfer sesuai nominal tagihan ke rekening BRI di atas, lalu unggah foto bukti transfer.',
                    'qr_image' => null,
                ],
            ],
        ],
        'qris' => [
            'label' => 'QRIS',
            'channels' => [
                'QRIS' => [
                    'label' => 'QRIS NusaPaws (All E-Wallet & Mobile Banking)',
                    'account_number' => 'NMID: ID1026000012345',
                    'account_name' => 'NusaPaws Official Store',
                    'instructions' => 'Scan kode QRIS NusaPaws menggunakan aplikasi bank atau e-wallet Anda, bayar sesuai total, lalu unggah screenshot bukti bayar.',
                    'qr_image' => 'images/qris-nusapaws.png',
                ],
            ],
        ],
        'ewallet' => [
            'label' => 'E-Wallet',
            'channels' => [
                'GoPay' => [
                    'label' => 'GoPay',
                    'account_number' => '081111111111',
                    'account_name' => 'NusaPaws Pet Shop',
                    'instructions' => 'Kirim saldo GoPay sesuai nominal tagihan ke nomor tujuan di atas, lalu unggah screenshot bukti transaksi.',
                    'qr_image' => null,
                ],
                'DANA' => [
                    'label' => 'DANA',
                    'account_number' => '081111111111',
                    'account_name' => 'NusaPaws Pet Shop',
                    'instructions' => 'Kirim saldo DANA sesuai nominal tagihan ke nomor tujuan di atas, lalu unggah screenshot bukti transaksi.',
                    'qr_image' => null,
                ],
                'OVO' => [
                    'label' => 'OVO',
                    'account_number' => '081111111111',
                    'account_name' => 'NusaPaws Pet Shop',
                    'instructions' => 'Kirim saldo OVO sesuai nominal tagihan ke nomor tujuan di atas, lalu unggah screenshot bukti transaksi.',
                    'qr_image' => null,
                ],
            ],
        ],
    ],
];
