<?php

namespace Tests\Feature;

use App\Livewire\Hr\PayrollShow;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\CashService;
use App\Services\PayrollService;
use Livewire\Livewire;

class PayrollTest extends FinanceTestCase
{
    private Employee $dosen;

    private Employee $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $u = User::create(['name' => 'Dosen', 'email' => 'dosen@kampus.test', 'password' => 'Rahasia123', 'is_active' => true]);
        $u->assignRole('pegawai');
        $this->dosen = Employee::create(['user_id' => $u->id, 'nip' => 'D001', 'name' => 'Dosen', 'kind' => 'dosen', 'position' => 'Lektor', 'unit' => 'SI', 'join_date' => '2015-01-01', 'base_salary' => 5000000, 'functional_allowance' => 1500000, 'transport_allowance' => 500000, 'sks_rate' => 150000, 'ptkp' => 'K1']);
        $this->staff = Employee::create(['nip' => 'T001', 'name' => 'Staf', 'kind' => 'tendik', 'position' => 'Staf', 'unit' => 'BAAK', 'join_date' => '2020-01-01', 'base_salary' => 4000000, 'overtime_rate' => 40000, 'ptkp' => 'TK0']);
        Employee::create(['nip' => 'N001', 'name' => 'Belum masuk', 'kind' => 'tendik', 'position' => 'Staf', 'unit' => 'BAAK', 'join_date' => now()->addMonths(3)->toDateString(), 'base_salary' => 4000000, 'ptkp' => 'TK0']);
    }

    public function test_perhitungan_slip_dan_pph21(): void
    {
        $svc = app(PayrollService::class);
        $r = $svc->compute($this->dosen, 3, 0, 100000, 'Koperasi');
        // Bruto: 5.000.000 + 1.500.000 + 500.000 + 3 × 150.000
        $this->assertSame(7450000, $r['gross']);
        $ded = collect($r['lines']['deductions'])->pluck(1, 0);
        $this->assertSame(65000, $ded['BPJS Kesehatan (1%)']);
        $this->assertSame(130000, $ded['BPJS Ketenagakerjaan JHT (2%)']);
        $this->assertSame(100000, $ded['Koperasi']);
        // Neto setahun: (7.450.000 − 372.500 − 195.000) × 12 − 63.000.000 = 19.590.000 → 5% = 979.500 / 12
        $this->assertSame(81625, $ded['PPh 21 (perkiraan)']);
        $this->assertSame($r['gross'] - $r['deductions'], $r['net']);
        $this->assertSame(0, $svc->pph21(4000000, 120000, 'K3'), 'Di bawah PTKP tidak kena pajak');
    }

    public function test_alur_draf_setuju_bayar_dan_slip_terlihat_pegawai(): void
    {
        $svc = app(PayrollService::class);
        $run = $svc->createRun(now()->format('Y-m'), $this->hr);
        $this->assertSame(2, $run->payslips()->count(), 'Pegawai yang belum mulai bekerja tidak ikut');

        $slip = $run->payslips()->where('employee_id', $this->staff->id)->first();
        Livewire::actingAs($this->hr)->test(PayrollShow::class, ['run' => $run])
            ->set("inputs.{$slip->id}.overtime_hours", 10)->call('saveSlip', $slip->id)
            ->call('approve')->assertForbidden();
        $this->assertSame(4400000, (int) $slip->fresh()->gross);

        $this->hr->assignRole('kepala-keuangan');
        try {
            $svc->approve($run->fresh(), $this->hr);
            $this->fail('Pembuat tidak boleh menyetujui sendiri');
        } catch (\App\Exceptions\BusinessRuleException $e) {
            $this->assertStringContainsString('berbeda', $e->getMessage());
        }
        $this->actingAs($this->dosen->user)->get(route('payslips.pdf', $run->payslips()->where('employee_id', $this->dosen->id)->first()))->assertForbidden();

        Livewire::actingAs($this->head)->test(PayrollShow::class, ['run' => $run])->call('approve')->set('accountId', (string) $this->bank->id)->call('pay');
        $run->refresh();
        $this->assertSame('paid', $run->status);
        $tx = CashTransaction::where('source_type', $run->getMorphClass())->firstOrFail();
        $this->assertSame((int) $run->payslips()->sum('net'), (int) $tx->amount);

        $mine = $run->payslips()->where('employee_id', $this->dosen->id)->first();
        $this->actingAs($this->dosen->user)->get(route('me.payslips'))->assertOk()->assertSee($run->label());
        $this->actingAs($this->dosen->user)->get(route('payslips.pdf', $mine))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->dosen->user)->get(route('payslips.pdf', $run->payslips()->where('employee_id', $this->staff->id)->first()))->assertForbidden();

        $this->expectExceptionMessage('sudah dibuat');
        $svc->createRun(now()->format('Y-m'), $this->hr);
    }

    public function test_kas_keluar_ditolak_bila_saldo_kurang(): void
    {
        $this->expectExceptionMessage('tidak cukup');
        app(CashService::class)->post(\App\Models\CashAccount::where('kind', 'cash')->first(), CashCategory::code('ATK'), 2000000, now(), 'Beli printer');
    }

    public function test_ekspor_dan_akses(): void
    {
        $run = app(PayrollService::class)->createRun(now()->format('Y-m'), $this->hr);
        $this->actingAs($this->hr)->get(route('hr.payroll.bank', $run))->assertOk();
        $this->actingAs($this->head)->get(route('hr.payroll.recap', $run))->assertOk();
        $this->actingAs($this->fin)->get(route('hr.payroll.show', $run))->assertForbidden();
        $this->assertTrue(PayrollRun::count() === 1);
    }
}
