<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $guarded = ['id'];

    public const KINDS = ['dosen' => 'Dosen', 'tendik' => 'Tenaga kependidikan'];

    public const PTKP = ['TK0' => 54000000, 'TK1' => 58500000, 'TK2' => 63000000, 'TK3' => 67500000, 'K0' => 58500000, 'K1' => 63000000, 'K2' => 67500000, 'K3' => 72000000];

    protected function casts(): array
    {
        return ['join_date' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class)->orderByDesc('id');
    }

    public function fixedPay(): int
    {
        return (int) $this->base_salary + (int) $this->position_allowance + (int) $this->functional_allowance;
    }
}
