<?php

namespace App\Livewire\Finance;

use App\Enums\PaymentMethod;
use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\BillInstallment;
use App\Models\TuitionBill;
use App\Services\TuitionService;
use Livewire\Component;

/** Staf keuangan: satu tagihan — bayar di loket, putuskan cicilan, hapus denda, batalkan. */
class BillShow extends Component
{
    use HandlesBusinessRules;

    public TuitionBill $bill;

    public string $method = 'cash';

    public string $reference = '';

    public string $note = '';

    public function pay(int $instId, TuitionService $service): void
    {
        $this->authorizePermission('finance.manage');
        $inst = BillInstallment::where('tuition_bill_id', $this->bill->id)->findOrFail($instId);
        if ($this->attempt(fn () => $service->pay($inst, PaymentMethod::from($this->method), $this->reference ?: null, auth()->id()) ?? true, 'Pembayaran dicatat dan masuk buku kas.')) {
            $this->reference = '';
            $payment = $this->bill->payments()->latest('id')->first();
            $this->dispatch('print-receipt', url: route('receipts.show', ['payment' => $payment, 'auto' => 1]));
        }
    }

    public function decide(bool $approve, TuitionService $service): void
    {
        $this->authorizePermission('finance.manage');
        if ($this->attempt(fn () => $service->decideInstallment($this->bill->fresh(), $approve, $this->note) ?? true, $approve ? 'Cicilan disetujui; jadwal angsuran dibuat.' : 'Pengajuan cicilan ditolak.')) {
            $this->note = '';
        }
    }

    public function waive(int $instId, TuitionService $service): void
    {
        $this->authorizePermission('finance.approve');
        $inst = BillInstallment::where('tuition_bill_id', $this->bill->id)->findOrFail($instId);
        $this->attempt(fn () => $service->waiveFine($inst) ?? true, 'Denda dihapus.');
    }

    public function void(TuitionService $service): void
    {
        $this->authorizePermission('finance.approve');
        $this->attempt(fn () => $service->void($this->bill->fresh(), $this->note) ?? true, 'Tagihan dibatalkan.');
    }

    public function render()
    {
        $b = $this->bill->fresh(['student.studyProgram', 'installments', 'payments.receiver', 'payments.installment', 'scholarship']);

        return view('livewire.finance.bill-show', ['b' => $b])->layout('components.layouts.app')->title('Tagihan '.$b->number);
    }
}
