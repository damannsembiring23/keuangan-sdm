<?php

namespace App\Livewire\Me;

use App\Contracts\Payable;
use App\Livewire\Concerns\HandlesBusinessRules;
use App\Livewire\Concerns\ManagesQris;
use App\Models\BillInstallment;
use App\Models\Setting;
use App\Models\TuitionBill;
use App\Services\TuitionService;
use Livewire\Component;

/** Mahasiswa: tagihan UKT, bayar angsuran dengan QRIS, ajukan cicilan, unduh bukti bayar. */
class MyBills extends Component
{
    use HandlesBusinessRules, ManagesQris;

    public ?int $payingId = null;

    public string $method = 'qris';

    public ?int $requestBillId = null;

    public int $count = 2;

    public string $reason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->student, 403, 'Akun Anda belum terhubung ke data mahasiswa.');
        $this->resumePendingQris();
        if ($this->qrisId) {
            $this->payingId = $this->currentQris()?->payable_id;
        }
    }

    private function student()
    {
        return auth()->user()->student;
    }

    public function pay(int $id): void
    {
        $inst = $this->installment($id);
        if (! $inst->isPayable()) {
            $this->dispatch('notify', message: 'Lunasi angsuran sebelumnya lebih dulu.', type: 'error');

            return;
        }
        $this->payingId = $inst->id;
        $this->qrisId = null;
    }

    protected function qrisBill(): ?Payable
    {
        $inst = $this->payingId ? $this->installment($this->payingId) : null;

        return $inst && $inst->amountDue() > 0 ? $inst : null;
    }

    protected function authorizeQris(): void
    {
        $this->student();
    }

    protected function qrisRecordedBy(): ?int
    {
        return null;
    }

    protected function afterQrisPaid(Payable $bill): void
    {
        $this->qrisId = null;
        $this->payingId = null;
        $payment = $bill->bill->payments()->where('bill_installment_id', $bill->id)->latest('id')->first();
        if ($payment) {
            $this->dispatch('print-receipt', url: route('receipts.show', ['payment' => $payment, 'auto' => 1]));
        }
    }

    public function requestInstallment(TuitionService $service): void
    {
        $bill = TuitionBill::where('student_id', $this->student()->id)->findOrFail($this->requestBillId);
        if ($this->attempt(fn () => $service->requestInstallment($bill, auth()->user(), $this->count, $this->reason) ?? true, 'Pengajuan cicilan terkirim ke bagian keuangan.')) {
            $this->reset('requestBillId', 'reason');
        }
    }

    private function installment(int $id): BillInstallment
    {
        return BillInstallment::whereHas('bill', fn ($q) => $q->where('student_id', $this->student()->id))->findOrFail($id);
    }

    public function render()
    {
        $student = $this->student()->load('studyProgram');

        return view('livewire.me.my-bills', [
            'student' => $student,
            'bills' => $student->bills()->with('installments', 'payments', 'scholarship')->get(),
            'paying' => $this->payingId ? $this->installment($this->payingId)->load('bill') : null,
            'bank' => Setting::bank(),
        ] + $this->qrisViewData())->layout('components.layouts.app')->title('Tagihan UKT');
    }
}
