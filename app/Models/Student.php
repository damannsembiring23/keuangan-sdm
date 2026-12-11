<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $guarded = ['id'];

    public const STATUSES = ['active' => 'Aktif', 'leave' => 'Cuti', 'graduated' => 'Lulus', 'out' => 'Keluar'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(TuitionBill::class)->orderByDesc('id');
    }

    public function scholarships(): HasMany
    {
        return $this->hasMany(StudentScholarship::class);
    }
}
