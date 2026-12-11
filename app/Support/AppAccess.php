<?php

namespace App\Support;

class AppAccess
{
    public const PERMISSIONS = [
        'bills.own' => 'Mahasiswa: melihat dan membayar tagihan UKT, mengajukan cicilan',
        'payslips.own' => 'Pegawai: melihat dan mengunduh slip gaji sendiri',
        'jobs.apply' => 'Pelamar: melihat status lamaran',
        'finance.manage' => 'Staf keuangan: tagihan, pembayaran loket, beasiswa, buku kas',
        'finance.approve' => 'Kepala keuangan: menyetujui dan membayarkan gaji, laporan',
        'hr.manage' => 'Staf SDM: data pegawai, penyusunan gaji, lowongan, seleksi pelamar',
    ];

    public const ROLES = [
        'mahasiswa' => ['dashboard.view', 'bills.own'],
        'pegawai' => ['dashboard.view', 'payslips.own'],
        'pelamar' => ['dashboard.view', 'jobs.apply'],
        'staf-keuangan' => ['dashboard.view', 'finance.manage', 'reports.view', 'payslips.own'],
        'kepala-keuangan' => ['dashboard.view', 'finance.manage', 'finance.approve', 'reports.view', 'payslips.own'],
        'staf-sdm' => ['dashboard.view', 'hr.manage', 'announcements.manage', 'payslips.own'],
    ];
}
