<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollRun extends Model
{
    protected $guarded = ['id'];

    public const STATUSES = ['draft' => 'Draf', 'approved' => 'Disetujui', 'paid' => 'Dibayarkan'];

    public const COLORS = ['draft' => 'bg-amber-100 text-amber-800', 'approved' => 'bg-sky-100 text-sky-800', 'paid' => 'bg-emerald-100 text-emerald-800'];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'cash_account_id');
    }

    public function label(): string
    {
        return Carbon::createFromFormat('Y-m-d', $this->period.'-01')->translatedFormat('F Y');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function statusColor(): string
    {
        return self::COLORS[$this->status] ?? '';
    }
}
