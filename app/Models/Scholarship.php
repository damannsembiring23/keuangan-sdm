<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Scholarship extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function awards(): HasMany
    {
        return $this->hasMany(StudentScholarship::class);
    }

    /** Potongan rupiah untuk tagihan sebesar $amount. */
    public function discountFor(int $amount): int
    {
        return min($amount, $this->kind === 'percent' ? (int) round($amount * $this->value / 100) : (int) $this->value);
    }

    public function valueLabel(): string
    {
        return $this->kind === 'percent' ? $this->value.'%' : \App\Support\Format::rupiah($this->value);
    }
}
