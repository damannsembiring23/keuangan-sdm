<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobOpening extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['opens_on' => 'date', 'closes_on' => 'date', 'is_published' => 'boolean'];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_published', true)->whereDate('opens_on', '<=', now());
    }

    public function isOpen(): bool
    {
        return $this->is_published && now()->startOfDay()->betweenIncluded($this->opens_on, $this->closes_on);
    }

    public function kindLabel(): string
    {
        return Employee::KINDS[$this->kind] ?? $this->kind;
    }
}
