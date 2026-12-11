<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TuitionBill extends Model
{
    protected $guarded = ['id'];

    public const STATUSES = ['unpaid' => 'Belum dibayar', 'partial' => 'Dicicil', 'paid' => 'Lunas', 'void' => 'Dibatalkan'];

    public const COLORS = ['unpaid' => 'bg-amber-100 text-amber-800', 'partial' => 'bg-sky-100 text-sky-800', 'paid' => 'bg-emerald-100 text-emerald-800', 'void' => 'bg-slate-100 text-slate-600'];

    public const INSTALLMENT = ['none' => '', 'requested' => 'Pengajuan cicilan menunggu', 'approved' => 'Cicilan disetujui', 'rejected' => 'Pengajuan cicilan ditolak'];

    protected function casts(): array
    {
        return ['due_on' => 'date'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(BillInstallment::class)->orderBy('seq');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BillPayment::class)->orderBy('paid_at');
    }

    public function netAmount(): int
    {
        return (int) $this->base_amount - (int) $this->discount;
    }

    public function totalFine(): int
    {
        return (int) $this->installments()->sum('fine');
    }

    public function outstanding(): int
    {
        return max(0, $this->netAmount() + $this->totalFine() - (int) $this->paid_amount);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function statusColor(): string
    {
        return self::COLORS[$this->status] ?? 'bg-slate-100 text-slate-700';
    }

    /** Status dihitung ulang dari angsuran. */
    public function refreshStatus(): void
    {
        $this->paid_amount = (int) $this->installments()->sum('paid_amount');
        if ($this->status !== 'void') {
            $this->status = $this->outstanding() === 0 ? 'paid' : ($this->paid_amount > 0 ? 'partial' : 'unpaid');
        }
        $this->save();
    }
}
