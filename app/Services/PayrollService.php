<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\CashAccount;
use App\Models\CashCategory;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Penggajian bulanan: draf (SDM) → disetujui (kepala keuangan, orang yang berbeda) → dibayar (kas keluar).
 * PPh 21 di sini perkiraan dengan metode tahunan disederhanakan, bukan perhitungan resmi TER.
 */
class PayrollService
{
    public function __construct(private CashService $cash) {}

    public function createRun(string $period, User $by): PayrollRun
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            throw new BusinessRuleException('Format periode YYYY-MM.');
        }
        if (PayrollRun::where('period', $period)->exists()) {
            throw new BusinessRuleException('Penggajian '.$period.' sudah dibuat.');
        }
        $end = Carbon::createFromFormat('Y-m-d', $period.'-01')->endOfMonth();
        if ($end->copy()->startOfMonth()->gt(now()->addMonth())) {
            throw new BusinessRuleException('Penggajian hanya bisa dibuat paling jauh untuk bulan depan.');
        }

        return DB::transaction(function () use ($period, $by, $end) {
            $run = PayrollRun::create(['period' => $period, 'status' => 'draft', 'created_by' => $by->id]);
            $employees = Employee::where('status', 'active')->whereDate('join_date', '<=', $end)->orderBy('kind')->orderBy('name')->get();
            if ($employees->isEmpty()) {
                throw new BusinessRuleException('Belum ada pegawai aktif.');
            }
            foreach ($employees as $i => $e) {
                $run->payslips()->create(['employee_id' => $e->id, 'number' => sprintf('SG%s-%04d', str_replace('-', '', $period), $i + 1)] + $this->compute($e, 0, 0, 0, null));
            }

            return $run;
        });
    }

    /** @return array{lines: array, gross: int, deductions: int, net: int} */
    public function compute(Employee $e, float $extraSks, float $overtime, int $otherDeduction, ?string $otherNote): array
    {
        $earn = array_filter([
            ['Gaji pokok', (int) $e->base_salary],
            ['Tunjangan jabatan', (int) $e->position_allowance],
            ['Tunjangan fungsional', (int) $e->functional_allowance],
            ['Tunjangan transport', (int) $e->transport_allowance],
            $extraSks > 0 ? ['Honor kelebihan mengajar ('.rtrim(rtrim(number_format($extraSks, 1, ',', ''), '0'), ',').' SKS)', (int) round($extraSks * $e->sks_rate)] : null,
            $overtime > 0 ? ['Lembur ('.rtrim(rtrim(number_format($overtime, 1, ',', ''), '0'), ',').' jam)', (int) round($overtime * $e->overtime_rate)] : null,
        ], fn ($l) => $l && $l[1] > 0);
        $gross = array_sum(array_column($earn, 1));

        $c = config('kampus.payroll');
        $fixed = $e->fixedPay();
        $bpjsKes = (int) round(min($fixed, $c['bpjs_kes_cap']) * $c['bpjs_kes_rate']);
        $jht = (int) round($fixed * $c['jht_rate']);
        $jp = (int) round(min($fixed, $c['jp_cap']) * $c['jp_rate']);
        $pph = $this->pph21($gross, $jht + $jp, $e->ptkp);

        $ded = array_filter([
            ['BPJS Kesehatan (1%)', $bpjsKes],
            ['BPJS Ketenagakerjaan JHT (2%)', $jht],
            ['BPJS Ketenagakerjaan JP (1%)', $jp],
            ['PPh 21 (perkiraan)', $pph],
            $otherDeduction > 0 ? [$otherNote ?: 'Potongan lain', $otherDeduction] : null,
        ], fn ($l) => $l && $l[1] > 0);
        $totalDed = array_sum(array_column($ded, 1));

        return [
            'lines' => ['earnings' => array_values($earn), 'deductions' => array_values($ded)],
            'gross' => $gross,
            'deductions' => $totalDed,
            'net' => max(0, $gross - $totalDed),
            'extra_sks' => $extraSks,
            'overtime_hours' => $overtime,
            'other_deduction' => $otherDeduction,
            'other_deduction_note' => $otherNote,
        ];
    }

    /** Perkiraan PPh 21 bulanan: (bruto − biaya jabatan − iuran pensiun) × 12 − PTKP, tarif progresif, dibagi 12. */
    public function pph21(int $gross, int $pension, string $ptkp): int
    {
        $jabatan = min((int) round($gross * 0.05), 500000);
        $annual = ($gross - $jabatan - $pension) * 12 - (Employee::PTKP[$ptkp] ?? Employee::PTKP['TK0']);
        $annual = (int) (floor(max(0, $annual) / 1000) * 1000);
        $tax = 0;
        $prev = 0;
        foreach ([[60000000, 0.05], [250000000, 0.15], [500000000, 0.25], [5000000000, 0.30], [PHP_INT_MAX, 0.35]] as [$limit, $rate]) {
            if ($annual <= $prev) {
                break;
            }
            $tax += (min($annual, $limit) - $prev) * $rate;
            $prev = $limit;
        }

        return (int) round($tax / 12);
    }

    public function updateSlip(Payslip $slip, float $extraSks, float $overtime, int $otherDeduction, ?string $note): void
    {
        $this->ensureDraft($slip->run);
        if ($extraSks < 0 || $extraSks > 24 || $overtime < 0 || $overtime > 100 || $otherDeduction < 0) {
            throw new BusinessRuleException('Periksa kembali angka SKS lebih (0–24), lembur (0–100 jam), atau potongan.');
        }
        $data = $this->compute($slip->employee, $slip->employee->kind === 'dosen' ? $extraSks : 0, $overtime, $otherDeduction, $note);
        if ($data['deductions'] > $data['gross']) {
            throw new BusinessRuleException('Potongan melebihi penghasilan bruto.');
        }
        $slip->update($data);
    }

    /** Hitung ulang semua slip dari data pegawai terbaru (mis. setelah kenaikan gaji). */
    public function recalculate(PayrollRun $run): void
    {
        $this->ensureDraft($run);
        foreach ($run->payslips()->with('employee')->get() as $slip) {
            $slip->update($this->compute($slip->employee, $slip->extra_sks, $slip->overtime_hours, (int) $slip->other_deduction, $slip->other_deduction_note));
        }
    }

    public function approve(PayrollRun $run, User $by): void
    {
        $this->ensureDraft($run);
        if ($run->created_by === $by->id) {
            throw new BusinessRuleException('Penggajian harus disetujui oleh orang yang berbeda dari pembuatnya.');
        }
        $run->update(['status' => 'approved', 'approved_by' => $by->id, 'approved_at' => now()]);
    }

    public function reopen(PayrollRun $run): void
    {
        if ($run->status !== 'approved') {
            throw new BusinessRuleException('Hanya penggajian yang disetujui dan belum dibayar yang bisa dibuka kembali.');
        }
        $run->update(['status' => 'draft', 'approved_by' => null, 'approved_at' => null]);
    }

    public function pay(PayrollRun $run, CashAccount $account, User $by): void
    {
        if ($run->status !== 'approved') {
            throw new BusinessRuleException('Penggajian harus disetujui sebelum dibayarkan.');
        }
        DB::transaction(function () use ($run, $account, $by) {
            $total = (int) $run->payslips()->sum('net');
            $this->cash->post($account, CashCategory::code('GAJI'), $total, now(), 'Gaji & honor '.$run->label().' ('.$run->payslips()->count().' pegawai)', 'PAYROLL-'.$run->period, $run, $by->id);
            $run->update(['status' => 'paid', 'paid_at' => now(), 'cash_account_id' => $account->id]);
        });
    }

    private function ensureDraft(PayrollRun $run): void
    {
        if ($run->status !== 'draft') {
            throw new BusinessRuleException('Penggajian '.$run->label().' sudah '.mb_strtolower($run->statusLabel()).'; buka kembali untuk mengubah.');
        }
    }
}
