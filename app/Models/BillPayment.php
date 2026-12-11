<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillPayment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'method' => PaymentMethod::class];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(TuitionBill::class, 'tuition_bill_id');
    }

    public function installment(): BelongsTo
    {
        return $this->belongsTo(BillInstallment::class, 'bill_installment_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
