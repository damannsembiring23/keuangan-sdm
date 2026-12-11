<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashAccount extends Model
{
    protected $guarded = ['id'];

    public function transactions(): HasMany
    {
        return $this->hasMany(CashTransaction::class);
    }

    public function balance(?string $until = null): int
    {
        $q = $this->transactions()->when($until, fn ($w) => $w->whereDate('date', '<=', $until));
        $in = (int) (clone $q)->where('direction', 'in')->sum('amount');
        $out = (int) (clone $q)->where('direction', 'out')->sum('amount');

        return (int) $this->opening_balance + $in - $out;
    }
}
