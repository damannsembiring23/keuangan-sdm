<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashCategory extends Model
{
    protected $guarded = ['id'];

    public static function code(string $code): self
    {
        return self::where('code', $code)->firstOrFail();
    }
}
