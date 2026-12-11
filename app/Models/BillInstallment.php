<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Exceptions\BusinessRuleException;
use App\Models\Concerns\HasQrisPayments;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu angsuran UKT; dibayar penuh per angsuran (QRIS, transfer, atau tunai). */
class BillInstallment extends Model implements Payable
{
    use HasQrisPayments;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'paid_at' => 'datetime'];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(TuitionBill::class, 'tuition_bill_id');
    }

    public function paymentReference(): string
    {
        return $this->bill->number.'-'.$this->seq;
    }

    public function amountDue(): int
    {
        return max(0, (int) $this->amount + (int) $this->fine - (int) $this->paid_amount);
    }

    public function isOverdue(): bool
    {
        return $this->amountDue() > 0 && $this->due_on->lt(now()->startOfDay());
    }

    /** Angsuran sebelumnya harus lunas dulu. */
    public function isPayable(): bool
    {
        return $this->amountDue() > 0 && $this->bill->status !== 'void'
            && ! $this->bill->installments()->where('seq', '<', $this->seq)->whereRaw('amount + fine > paid_amount')->exists();
    }

    public function recordPayment(int $amount, string $method, ?string $reference, ?int $userId): void
    {
        app(\App\Services\TuitionService::class)->applyPayment($this, $amount, $method, $reference, $userId);
    }
}
