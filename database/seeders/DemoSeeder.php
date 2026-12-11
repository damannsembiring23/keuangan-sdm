<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Models\Announcement;
use App\Models\CashAccount;
use App\Models\CashCategory;
use App\Models\Employee;
use App\Models\JobApplication;
use App\Models\JobOpening;
use App\Models\Scholarship;
use App\Models\Student;
use App\Models\StudentScholarship;
use App\Models\StudyProgram;
use App\Models\TuitionBill;
use App\Models\User;
use App\Services\CashService;
use App\Services\PayrollService;
use App\Services\RecruitmentService;
use App\Services\TuitionService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Data contoh keuangan & SDM (fiktif): satu semester berjalan, tiga bulan gaji, buku kas, dan rekrutmen. */
class DemoSeeder extends Seeder
{
    private array $first = ['Andi', 'Bunga', 'Citra', 'Daniel', 'Elisa', 'Fajar', 'Grace', 'Hendra', 'Indah', 'Jonathan', 'Kartika', 'Leo', 'Maya', 'Nico', 'Olivia', 'Putra', 'Rahel', 'Samuel', 'Tiara', 'Usman', 'Vina', 'Wahyu', 'Yosua', 'Zahra'];

    private array $last = ['Siregar', 'Tarigan', 'Nainggolan', 'Pardede', 'Lubis', 'Ginting', 'Hutapea', 'Sinaga', 'Purba', 'Manurung', 'Simanjuntak', 'Saragih', 'Damanik', 'Sitompul'];

    public function run(): void
    {
        $tuition = app(TuitionService::class);
        $cash = app(CashService::class);
        $payroll = app(PayrollService::class);

        // ---------- Akun staf ----------
        $fin = UserSeeder::make('keuangan@kampus.test', 'Lidya Sembiring, S.E.', 'staf-keuangan');
        $head = UserSeeder::make('kabag.keuangan@kampus.test', 'Robert Panggabean, S.E., M.Ak.', 'kepala-keuangan');
        $hr = UserSeeder::make('sdm@kampus.test', 'Yuliana Ginting, S.Psi.', 'staf-sdm');

        // ---------- Rekening & kategori ----------
        $kas = CashAccount::create(['name' => 'Kas kecil', 'kind' => 'cash', 'opening_balance' => 15000000]);
        $bankIn = CashAccount::create(['name' => 'Bank Nusantara · rekening penerimaan', 'kind' => 'bank', 'account_number' => '0123-01-000777-30-1', 'opening_balance' => 850000000]);
        $bankOps = CashAccount::create(['name' => 'Bank Nusantara · rekening operasional', 'kind' => 'bank', 'account_number' => '0123-01-000778-30-5', 'opening_balance' => 1200000000]);
        foreach ([['UKT', 'UKT & denda mahasiswa', 'in'], ['HIBAH', 'Hibah & kerja sama', 'in'], ['SEWA', 'Sewa fasilitas', 'in'], ['LAININ', 'Penerimaan lain', 'in'],
            ['GAJI', 'Gaji & honor', 'out'], ['UTIL', 'Listrik, air & internet', 'out'], ['ATK', 'Alat tulis & cetak', 'out'], ['PEMELIHARAAN', 'Pemeliharaan gedung', 'out'],
            ['KEGIATAN', 'Kegiatan kemahasiswaan', 'out'], ['OPS', 'Operasional lain', 'out']] as [$code, $name, $dir]) {
            CashCategory::create(['code' => $code, 'name' => $name, 'direction' => $dir]);
        }

        // ---------- Mahasiswa ----------
        $programs = StudyProgram::orderBy('code')->get();
        $demoUser = UserSeeder::make('mahasiswa@kampus.test', 'Nadia Putri Siregar', 'mahasiswa');
        $students = collect([Student::create(['user_id' => $demoUser->id, 'nim' => '2257201001', 'name' => 'Nadia Putri Siregar', 'study_program_id' => $programs->firstWhere('code', '57201')->id, 'entry_year' => 2022, 'ukt_group' => 4])]);
        for ($i = 1; $i < 40; $i++) {
            $prodi = $programs[$i % $programs->count()];
            $nim = (2022 + $i % 4).substr($prodi->code, 0, 3).sprintf('%04d', 100 + $i);
            $name = $this->first[$i % count($this->first)].' '.$this->last[($i * 5) % count($this->last)];
            $u = UserSeeder::make($nim.'@student.kampus.test', $name, 'mahasiswa');
            $students->push(Student::create(['user_id' => $u->id, 'nim' => $nim, 'name' => $name, 'study_program_id' => $prodi->id, 'entry_year' => 2022 + $i % 4,
                'ukt_group' => [1, 2, 3, 3, 4, 3, 5, 2][$i % 8], 'status' => in_array($i, [7, 23], true) ? 'leave' : 'active']));
        }

        $kip = Scholarship::create(['name' => 'KIP Kuliah', 'sponsor' => 'Pemerintah', 'kind' => 'percent', 'value' => 100]);
        $pres = Scholarship::create(['name' => 'Beasiswa Prestasi Akademik', 'sponsor' => 'Yayasan Cendekia', 'kind' => 'percent', 'value' => 50]);
        $yay = Scholarship::create(['name' => 'Bantuan Yayasan', 'sponsor' => 'Yayasan Cendekia', 'kind' => 'fixed', 'value' => 2000000]);
        foreach (['2026/2027 Ganjil', '2026/2027 Genap'] as $term) {
            foreach ([[3, $kip], [11, $kip], [5, $pres], [17, $pres], [9, $yay], [29, $yay]] as [$idx, $sch]) {
                StudentScholarship::create(['student_id' => $students[$idx]->id, 'scholarship_id' => $sch->id, 'term' => $term, 'note' => 'SK Rektor No. '.(100 + $idx).'/SK/2026']);
            }
        }

        // ---------- Semester Ganjil: terbit Agustus, sebagian besar lunas ----------
        $this->at('2026-08-10 09:00', fn () => $tuition->generate('2026/2027 Ganjil', Carbon::parse('2026-09-15')));
        $ganjil = TuitionBill::where('term', '2026/2027 Ganjil')->with('student')->orderBy('id')->get();

        // Cicilan disetujui untuk akun demo dan dua mahasiswa lain.
        foreach ([0, 13, 21] as $idx) {
            $bill = $ganjil->firstWhere('student_id', $students[$idx]->id);
            $this->at('2026-08-20 10:00', function () use ($tuition, $bill, $students, $idx) {
                $tuition->requestInstallment($bill, $students[$idx]->user, 3, 'Orang tua baru memasuki masa pensiun sehingga penghasilan keluarga berkurang.');
                $tuition->decideInstallment($bill->fresh(), true, 'Disetujui sesuai kebijakan cicilan.');
            });
        }
        foreach ($ganjil as $k => $bill) {
            $bill->refresh();
            if ($bill->status === 'paid' || in_array($k, [35, 37, 38], true)) {
                continue; // KIP penuh, atau dibiarkan menunggak
            }
            foreach ($bill->installments as $inst) {
                if ($inst->due_on->gt(Carbon::parse('2026-12-08'))) {
                    break; // angsuran yang belum jatuh tempo dibiarkan
                }
                $day = $inst->due_on->copy()->subDays(1 + ($k * 3) % 20)->setTime(8 + $k % 8, 15);
                $method = [PaymentMethod::Qris, PaymentMethod::Transfer, PaymentMethod::Qris, PaymentMethod::Cash][$k % 4];
                $this->at($day, fn () => $tuition->pay($inst->fresh(), $method, $method === PaymentMethod::Transfer ? 'TRF'.$day->format('ymd').sprintf('%03d', $k) : null, $method === PaymentMethod::Qris ? null : $fin->id));
            }
        }
        $this->at('2026-09-16 01:00', fn () => $tuition->applyFines());
        $this->at('2026-11-16 01:00', fn () => $tuition->applyFines());

        // ---------- Semester Genap: baru terbit, satu pengajuan cicilan menunggu ----------
        $this->at('2026-12-01 09:00', fn () => $tuition->generate('2026/2027 Genap', Carbon::parse('2027-01-31')));
        $req = TuitionBill::where('term', '2026/2027 Genap')->where('student_id', $students[19]->id)->first();
        $this->at('2026-12-05 14:00', fn () => $tuition->requestInstallment($req, $students[19]->user, 2, 'Usaha keluarga sedang sepi setelah banjir bulan lalu, mohon dapat dicicil dua kali.'));
        foreach (TuitionBill::where('term', '2026/2027 Genap')->where('status', 'unpaid')->where('installment_status', 'none')->where('student_id', '!=', $students[0]->id)->orderBy('id')->take(8)->get() as $k => $bill) {
            $this->at(Carbon::parse('2026-12-0'.(2 + $k % 6))->setTime(10, 0), fn () => $tuition->pay($bill->installments()->first(), PaymentMethod::Qris, null, null));
        }

        // ---------- Pegawai ----------
        $emp = function (string $email, string $nip, string $name, string $kind, string $pos, string $unit, int $base, int $posA, int $funcA, string $ptkp, string $join) {
            $u = UserSeeder::make($email, $name, 'pegawai');
            return Employee::create(['user_id' => $u->id, 'nip' => $nip, 'name' => $name, 'kind' => $kind, 'position' => $pos, 'unit' => $unit, 'join_date' => $join,
                'base_salary' => $base, 'position_allowance' => $posA, 'functional_allowance' => $funcA, 'transport_allowance' => 600000, 'ptkp' => $ptkp,
                'sks_rate' => $kind === 'dosen' ? 150000 : 0, 'overtime_rate' => $kind === 'tendik' ? 40000 : 0,
                'bank_name' => 'Bank Nusantara', 'bank_account' => '0123-02-'.substr($nip, -6).'-30', 'npwp' => '09.'.substr($nip, -3).'.456.7-121.000']);
        };
        $emp('dosen@kampus.test', '198503212010122001', 'Sari Wulandari, S.Kom., M.T.I.', 'dosen', 'Lektor', 'Prodi Sistem Informasi', 5200000, 0, 1600000, 'K1', '2010-12-01');
        $emp('andreas.ginting@kampus.test', '197804122005011002', 'Dr. Andreas Ginting, M.Kom.', 'dosen', 'Kepala Program Studi', 'Prodi Sistem Informasi', 6800000, 2500000, 2400000, 'K2', '2005-01-03');
        $emp('yohana.sitepu@kampus.test', '198205152008012003', 'Dr. Yohana Sitepu, M.T.', 'dosen', 'Lektor Kepala', 'Prodi Informatika', 6400000, 0, 2400000, 'K0', '2008-01-02');
        $emp('rudi.siahaan@kampus.test', '198606142014041004', 'Rudi Siahaan, S.Kom., M.Eng.', 'dosen', 'Asisten Ahli', 'Prodi Informatika', 4600000, 0, 1000000, 'TK0', '2014-04-01');
        $emp('lestari.pane@kampus.test', '197911302006042005', 'Dr. Lestari Pane, S.E., M.M.', 'dosen', 'Dekan', 'Fakultas Ekonomi & Bisnis', 7200000, 4000000, 2400000, 'K3', '2006-04-03');
        $emp('hasan.basri@kampus.test', '198109052009011006', 'Hasan Basri, S.H., M.H.', 'dosen', 'Lektor', 'Prodi Ilmu Hukum', 5400000, 0, 1600000, 'K2', '2009-01-05');
        $e7 = Employee::create(['user_id' => $fin->id, 'nip' => '199002142015032007', 'name' => $fin->name, 'kind' => 'tendik', 'position' => 'Staf Keuangan', 'unit' => 'Bagian Keuangan', 'join_date' => '2015-03-02', 'base_salary' => 4200000, 'position_allowance' => 0, 'functional_allowance' => 0, 'transport_allowance' => 600000, 'ptkp' => 'K0', 'overtime_rate' => 40000, 'bank_name' => 'Bank Nusantara', 'bank_account' => '0123-02-032007-30']);
        $fin->assignRole('pegawai');
        $emp('agus.saragih@kampus.test', '198707082012011008', 'Agus Saragih, A.Md.', 'tendik', 'Pranata Laboratorium', 'Laboratorium Komputer', 3900000, 0, 500000, 'K1', '2012-01-02');
        $emp('rina.marpaung@kampus.test', '199204252018012009', 'Rina Marpaung, S.Kom.', 'tendik', 'Staf BAAK', 'Biro Administrasi Akademik', 4000000, 0, 0, 'TK0', '2018-01-02');
        $emp('tono.damanik@kampus.test', '198012012004121010', 'Tono Damanik', 'tendik', 'Pengemudi', 'Bagian Umum', 3400000, 0, 0, 'K2', '2004-12-01');

        // ---------- Penggajian Sep–Nov dibayar, Des draf ----------
        foreach (['2026-09', '2026-10', '2026-11'] as $p) {
            $run = $this->at($p.'-20 09:00', fn () => $payroll->createRun($p, $hr));
            foreach ($run->payslips()->with('employee')->get() as $i => $slip) {
                if ($slip->employee->kind === 'dosen' && $i % 2 === 0) {
                    $payroll->updateSlip($slip, 3 + $i % 3, 0, $i === 4 ? 250000 : 0, $i === 4 ? 'Iuran koperasi' : null);
                } elseif ($slip->employee->kind === 'tendik' && $i % 3 === 0) {
                    $payroll->updateSlip($slip, 0, 6 + $i, 0, null);
                }
            }
            $this->at($p.'-24 10:00', fn () => $payroll->approve($run->fresh(), $head));
            $this->at($p.'-25 09:00', fn () => $payroll->pay($run->fresh(), $bankOps, $head));
        }
        $this->at('2026-12-05 09:00', fn () => $payroll->createRun('2026-12', $hr));

        // ---------- Transaksi kas manual ----------
        $manual = [
            ['2026-08-05', $bankOps, 'UTIL', 18450000, 'Tagihan listrik PLN Juli 2026'], ['2026-08-12', $kas, 'ATK', 2350000, 'Kertas, tinta, dan map untuk penerimaan mahasiswa baru'],
            ['2026-08-28', $bankIn, 'HIBAH', 150000000, 'Hibah penelitian kompetitif tahap 1'], ['2026-09-05', $bankOps, 'UTIL', 19100000, 'Tagihan listrik PLN Agustus 2026'],
            ['2026-09-18', $bankOps, 'KEGIATAN', 12500000, 'Dana kegiatan Pekan Orientasi Mahasiswa'], ['2026-10-03', $bankOps, 'UTIL', 18800000, 'Tagihan listrik PLN September 2026'],
            ['2026-10-14', $bankIn, 'SEWA', 7500000, 'Sewa aula untuk seminar asosiasi profesi'], ['2026-10-22', $bankOps, 'PEMELIHARAAN', 32000000, 'Perbaikan atap Gedung B'],
            ['2026-11-04', $bankOps, 'UTIL', 17900000, 'Tagihan listrik PLN Oktober 2026'], ['2026-11-11', $kas, 'ATK', 1850000, 'Cetak sertifikat dan amplop wisuda'],
            ['2026-11-26', $bankIn, 'HIBAH', 75000000, 'Kerja sama pelatihan dengan Pemkab Karo'], ['2026-12-03', $bankOps, 'UTIL', 18300000, 'Tagihan listrik PLN November 2026'],
            ['2026-12-04', $kas, 'OPS', 950000, 'Konsumsi rapat koordinasi akhir tahun'],
        ];
        foreach ($manual as [$date, $acc, $code, $amount, $desc]) {
            $this->at($date.' 11:00', fn () => $cash->post($acc, CashCategory::code($code), $amount, now(), $desc, 'BKT/'.str_replace('-', '', $date), null, $fin->id));
        }

        // ---------- Rekrutmen ----------
        $rec = app(RecruitmentService::class);
        $o1 = JobOpening::create(['slug' => 'dosen-tetap-informatika-2027', 'title' => 'Dosen Tetap Program Studi Informatika', 'kind' => 'dosen', 'unit' => 'Fakultas Teknologi Informasi', 'quota' => 2,
            'opens_on' => '2026-11-15', 'closes_on' => now()->addDays(20)->toDateString(), 'is_published' => true,
            'description' => "Mengajar mata kuliah bidang kecerdasan buatan dan rekayasa data, membimbing tugas akhir, serta melaksanakan penelitian dan pengabdian kepada masyarakat.\nPenempatan di kampus utama Kota Medan.",
            'requirements' => "Pendidikan minimal S2 Informatika/Ilmu Komputer, linier dengan S1\nIPK S2 minimal 3,25\nUsia maksimal 40 tahun\nMemiliki publikasi ilmiah menjadi nilai tambah\nBersedia bekerja penuh waktu"]);
        $o2 = JobOpening::create(['slug' => 'staf-administrasi-keuangan-2027', 'title' => 'Staf Administrasi Keuangan', 'kind' => 'tendik', 'unit' => 'Bagian Keuangan', 'quota' => 1,
            'opens_on' => '2026-11-20', 'closes_on' => now()->addDays(10)->toDateString(), 'is_published' => true,
            'description' => "Mencatat penerimaan dan pengeluaran, melayani pembayaran mahasiswa di loket, serta menyusun rekonsiliasi bank bulanan.",
            'requirements' => "Pendidikan minimal S1 Akuntansi\nMenguasai spreadsheet\nTeliti dan jujur\nPengalaman di bidang keuangan menjadi nilai tambah"]);
        JobOpening::create(['slug' => 'pranata-laboratorium-komputer-2026', 'title' => 'Pranata Laboratorium Komputer', 'kind' => 'tendik', 'unit' => 'Laboratorium Komputer', 'quota' => 1,
            'opens_on' => '2026-09-01', 'closes_on' => '2026-09-30', 'is_published' => true,
            'description' => 'Merawat perangkat laboratorium dan mendampingi praktikum.', 'requirements' => "Minimal D3 Teknik Komputer\nMampu merakit dan merawat jaringan"]);
        $cv = \App\Support\Pdf::render('pdf.sample-document', ['title' => 'Contoh CV pelamar']);
        $applicants = [
            ['pelamar@kampus.test', 'Michael Tambunan, M.Kom.', $o1, 'S2', 'Universitas Nusantara Raya', 3.71, 2, 'test'],
            ['dina.pelamar@contoh.test', 'Dina Sihombing, M.Cs.', $o1, 'S2', 'Institut Teknologi Medan', 3.82, 4, 'interview', 84, null],
            ['reza.pelamar@contoh.test', 'Reza Nasution, M.T.', $o1, 'S2', 'Universitas Sumatera Timur', 3.40, 1, 'screening'],
            ['siska.pelamar@contoh.test', 'Siska Pakpahan, M.Kom.', $o1, 'S2', 'Universitas Nusantara Raya', 3.55, 0, 'applied'],
            ['bram.pelamar@contoh.test', 'Bram Hutagalung, M.Sc.', $o1, 'S2', 'Universitas Teknologi Asia', 3.90, 6, 'offered', 88, 90],
            ['wulan.pelamar@contoh.test', 'Wulan Sari, S.Ak.', $o2, 'S1', 'Politeknik Akuntansi Medan', 3.45, 2, 'applied'],
            ['joel.pelamar@contoh.test', 'Joel Silitonga, S.E.', $o2, 'S1', 'Universitas Medan Area Raya', 3.10, 3, 'rejected'],
            ['nia.pelamar@contoh.test', 'Nia Ramadhani, S.Ak.', $o2, 'S1', 'Universitas Sumatera Timur', 3.62, 1, 'screening'],
        ];
        foreach ($applicants as $k => $row) {
            [$email, $name, $opening, $edu, $inst, $gpa, $exp, $stage] = $row;
            $u = UserSeeder::make($email, $name, 'pelamar');
            $app = $this->at(now()->subDays(12 - $k)->format('Y-m-d 09:00'), fn () => $rec->apply($opening, $u, ['phone' => '0813 7000 '.(1000 + $k), 'education' => $edu, 'institution' => $inst, 'gpa' => $gpa, 'experience_years' => $exp,
                'cover_letter' => 'Saya tertarik bergabung karena visi kampus pada pendidikan yang dekat dengan kebutuhan industri dan masyarakat. Pengalaman saya mengajar dan meneliti relevan dengan posisi ini.'],
                UploadedFile::fake()->createWithContent('cv-'.$k.'.pdf', $cv)));
            $order = ['applied', 'screening', 'test', 'interview', 'offered'];
            $target = $stage === 'rejected' ? 'screening' : $stage;
            foreach (array_slice($order, 1, array_search($target, $order, true)) as $step) {
                $score = match ($app->fresh()->stage) { 'test' => $row[8] ?? 80, 'interview' => $row[9] ?? 85, default => null };
                $rec->move($app->fresh(), $hr, $step, $step === 'test' ? 'Tes tertulis Kamis pukul 09.00 di Gedung A lantai 3.' : null, $score);
            }
            if ($stage === 'rejected') {
                $rec->move($app->fresh(), $hr, 'rejected', 'Pengalaman belum sesuai kebutuhan.');
            }
        }

        Announcement::create(['title' => 'Batas pembayaran UKT semester genap 2026/2027', 'category' => 'keuangan', 'author_id' => $fin->id, 'is_published' => true, 'published_at' => Carbon::parse('2026-12-01 10:00'),
            'body' => "Tagihan UKT semester genap sudah terbit dengan batas pembayaran 31 Januari 2027.\nPembayaran dapat dilakukan dengan QRIS dari menu Tagihan UKT. Mahasiswa yang membutuhkan cicilan dapat mengajukannya sebelum batas pembayaran."]);
        Announcement::create(['title' => 'Rekrutmen dosen tetap Program Studi Informatika', 'category' => 'umum', 'author_id' => $hr->id, 'is_published' => true, 'published_at' => Carbon::parse('2026-11-15 09:00'),
            'body' => "Kampus membuka lowongan dua dosen tetap bidang kecerdasan buatan dan rekayasa data.\nLamaran dikirim daring melalui halaman Lowongan kerja."]);
    }

    /** Jalankan aksi seolah-olah pada waktu tertentu (agar riwayat demo realistis). */
    private function at(Carbon|string $when, callable $fn): mixed
    {
        Carbon::setTestNow($when instanceof Carbon ? $when : Carbon::parse($when));
        try {
            return $fn();
        } finally {
            Carbon::setTestNow();
        }
    }
}
