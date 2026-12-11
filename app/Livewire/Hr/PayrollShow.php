<?php

namespace App\Livewire\Hr;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\CashAccount;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Services\PayrollService;
use Livewire\Component;

/** Satu periode penggajian: isi SKS lebih / lembur / potongan, setujui, bayar. */
class PayrollShow extends Component
{
    use HandlesBusinessRules;

    public PayrollRun $run;

    /** @var array<int, array{extra_sks: mixed, overtime_hours: mixed, other_deduction: mixed, other_deduction_note: ?string}> */
    public array $inputs = [];

    public string $accountId = '';

    public ?int $detailId = null;

    public function mount(PayrollRun $run): void
    {
        abort_unless(auth()->user()->canAny(['hr.manage', 'finance.approve']), 403);
        $this->run = $run;
        $this->fillInputs();
        $this->accountId = (string) (CashAccount::where('kind', 'bank')->value('id') ?? '');
    }

    private function fillInputs(): void
    {
        foreach ($this->run->payslips as $s) {
            $this->inputs[$s->id] = ['extra_sks' => $s->extra_sks ?: '', 'overtime_hours' => $s->overtime_hours ?: '', 'other_deduction' => $s->other_deduction ?: '', 'other_deduction_note' => (string) $s->other_deduction_note];
        }
    }

    public function saveSlip(int $id, PayrollService $service): void
    {
        $this->authorizePermission('hr.manage');
        $slip = Payslip::where('payroll_run_id', $this->run->id)->findOrFail($id);
        $i = $this->inputs[$id] ?? [];
        $this->attempt(fn () => $service->updateSlip($slip, (float) ($i['extra_sks'] ?: 0), (float) ($i['overtime_hours'] ?: 0), (int) ($i['other_deduction'] ?: 0), ($i['other_deduction_note'] ?? '') ?: null) ?? true, 'Slip '.$slip->employee->name.' diperbarui.');
    }

    public function recalculate(PayrollService $service): void
    {
        $this->authorizePermission('hr.manage');
        $this->attempt(fn () => $service->recalculate($this->run->fresh()) ?? true, 'Semua slip dihitung ulang dari data pegawai terbaru.');
    }

    public function approve(PayrollService $service): void
    {
        $this->authorizePermission('finance.approve');
        $this->attempt(fn () => $service->approve($this->run->fresh(), auth()->user()) ?? true, 'Penggajian disetujui.');
    }

    public function reopen(PayrollService $service): void
    {
        $this->authorizePermission('finance.approve');
        $this->attempt(fn () => $service->reopen($this->run->fresh()) ?? true, 'Penggajian dibuka kembali untuk diperbaiki.');
    }

    public function pay(PayrollService $service): void
    {
        $this->authorizePermission('finance.approve');
        $account = CashAccount::find($this->accountId);
        if (! $account) {
            $this->dispatch('notify', message: 'Pilih rekening sumber dana.', type: 'error');

            return;
        }
        $this->attempt(fn () => $service->pay($this->run->fresh(), $account, auth()->user()) ?? true, 'Gaji dibayarkan dan tercatat di buku kas. Slip kini terlihat oleh pegawai.');
    }

    public function render()
    {
        $run = $this->run->fresh(['approver', 'account']);
        $slips = $run->payslips()->with('employee')->get()->sortBy(fn ($s) => $s->employee->kind.$s->employee->name)->values();

        return view('livewire.hr.payroll-show', [
            'r' => $run,
            'slips' => $slips,
            'totals' => ['gross' => $slips->sum('gross'), 'deductions' => $slips->sum('deductions'), 'net' => $slips->sum('net')],
            'accounts' => CashAccount::orderBy('id')->get(),
            'detail' => $this->detailId ? $slips->firstWhere('id', $this->detailId) : null,
            'creator' => \App\Models\User::find($run->created_by),
        ])->layout('components.layouts.app')->title('Penggajian '.$run->label());
    }
}
