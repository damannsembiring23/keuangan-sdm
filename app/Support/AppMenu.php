<?php

namespace App\Support;

use App\Models\User;

class AppMenu
{
    public static function sections(): array
    {
        return [
            'Saya' => [
                ['label' => 'Tagihan UKT', 'route' => 'me.bills', 'match' => 'me.bills', 'can' => 'bills.own', 'icon' => 'cash', 'requires' => 'student'],
                ['label' => 'Slip gaji', 'route' => 'me.payslips', 'match' => 'me.payslips', 'can' => 'payslips.own', 'icon' => 'file-text', 'requires' => 'employee'],
                ['label' => 'Lamaran saya', 'route' => 'me.applications', 'match' => 'me.applications', 'can' => 'jobs.apply', 'icon' => 'inbox'],
            ],
            'Keuangan mahasiswa' => [
                ['label' => 'Tagihan', 'route' => 'finance.bills', 'match' => 'finance.bills|finance.bill', 'can' => 'finance.manage', 'icon' => 'cash', 'badge' => 'installments'],
                ['label' => 'Terbitkan tagihan', 'route' => 'finance.generate', 'match' => 'finance.generate', 'can' => 'finance.manage', 'icon' => 'plus'],
                ['label' => 'Beasiswa', 'route' => 'finance.scholarships', 'match' => 'finance.scholarships|finance.awards', 'can' => 'finance.manage', 'icon' => 'award'],
                ['label' => 'Mahasiswa', 'route' => 'finance.students', 'match' => 'finance.students', 'can' => 'finance.manage', 'icon' => 'users'],
            ],
            'Kas & laporan' => [
                ['label' => 'Buku kas & bank', 'route' => 'finance.cash', 'match' => 'finance.cash', 'can' => 'finance.manage', 'icon' => 'book'],
                ['label' => 'Laporan keuangan', 'route' => 'finance.report', 'match' => 'finance.report', 'can' => 'finance.manage', 'icon' => 'chart'],
                ['label' => 'Rekening & kategori', 'route' => 'finance.accounts', 'match' => 'finance.accounts|finance.categories', 'can' => 'finance.manage', 'icon' => 'building'],
            ],
            'SDM' => [
                ['label' => 'Penggajian', 'route' => 'hr.payroll', 'match' => 'hr.payroll|hr.payroll.show', 'can' => 'hr.manage|finance.approve', 'icon' => 'cash', 'badge' => 'payroll'],
                ['label' => 'Pegawai', 'route' => 'hr.employees', 'match' => 'hr.employees', 'can' => 'hr.manage', 'icon' => 'id-card'],
                ['label' => 'Lowongan', 'route' => 'hr.openings', 'match' => 'hr.openings', 'can' => 'hr.manage', 'icon' => 'megaphone'],
                ['label' => 'Pelamar', 'route' => 'hr.applications', 'match' => 'hr.applications|hr.application', 'can' => 'hr.manage', 'icon' => 'users', 'badge' => 'applicants'],
            ],
        ];
    }

    public static function hasProfile(User $user, string $requires): bool
    {
        return match ($requires) {
            'student' => $user->student()->exists(),
            'employee' => $user->employee()->exists(),
            default => true,
        };
    }
}
