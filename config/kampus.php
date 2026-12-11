<?php

return [
    'app_title' => env('KAMPUS_APP_TITLE', 'Keuangan & SDM'),
    'app_tagline' => env('KAMPUS_APP_TAGLINE', 'Tagihan UKT dengan beasiswa dan cicilan, buku kas dan bank, penggajian dosen dan staf, serta rekrutmen pegawai — dalam satu sistem.'),
    'login_hint' => env('KAMPUS_LOGIN_HINT', 'Mahasiswa, pegawai, staf keuangan, dan pelamar: masuk dengan akun masing-masing.'),
    'quick_accounts' => [
        'keuangan@kampus.test' => 'Staf keuangan', 'kabag.keuangan@kampus.test' => 'Kepala keuangan', 'sdm@kampus.test' => 'Staf SDM',
        'mahasiswa@kampus.test' => 'Mahasiswa', 'dosen@kampus.test' => 'Pegawai', 'pelamar@kampus.test' => 'Pelamar', 'admin@kampus.test' => 'Admin',
    ],
    'developer' => [
        'name' => env('KAMPUS_DEVELOPER_NAME', 'Daman Sembiring'),
        'url' => env('KAMPUS_DEVELOPER_URL', 'https://github.com/damannsembiring23'),
    ],
    'support_contact' => env('KAMPUS_SUPPORT_CONTACT', 'Bagian Keuangan: (061) 456 7894'),
    'version' => env('KAMPUS_VERSION', '1.0.0'),
    'demo' => (bool) env('KAMPUS_DEMO', false),
    'max_upload_kb' => 5120,

    // Keuangan mahasiswa (rupiah per semester, per kelompok UKT 1–5)
    'ukt_rates' => [1 => 2500000, 2 => 4000000, 3 => 5500000, 4 => 7000000, 5 => 8500000],
    'leave_fee' => (int) env('KAMPUS_LEAVE_FEE', 750000),
    'late_fee' => (int) env('KAMPUS_LATE_FEE', 100000),
    'max_installments' => 3,
    'cash_account' => 'Kas kecil',
    'bank_account' => 'Bank Nusantara · rekening penerimaan',

    // Penggajian (perkiraan; sesuaikan dengan aturan terbaru sebelum dipakai sungguhan)
    'payroll' => [
        'bpjs_kes_rate' => 0.01, 'bpjs_kes_cap' => 12000000,
        'jht_rate' => 0.02,
        'jp_rate' => 0.01, 'jp_cap' => 10547400,
        'default_sks_rate' => 150000, 'default_overtime_rate' => 40000,
    ],
];
