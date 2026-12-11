<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobApplication extends Model
{
    protected $guarded = ['id'];

    /** Tahap berurutan; "rejected" bisa terjadi di tahap mana pun. */
    public const STAGES = ['applied' => 'Lamaran masuk', 'screening' => 'Seleksi berkas', 'test' => 'Tes tertulis', 'interview' => 'Wawancara', 'offered' => 'Penawaran', 'hired' => 'Diterima', 'rejected' => 'Tidak lolos'];

    public const COLORS = ['applied' => 'bg-slate-100 text-slate-700', 'screening' => 'bg-sky-100 text-sky-800', 'test' => 'bg-indigo-100 text-indigo-800', 'interview' => 'bg-violet-100 text-violet-800', 'offered' => 'bg-amber-100 text-amber-800', 'hired' => 'bg-emerald-100 text-emerald-800', 'rejected' => 'bg-rose-100 text-rose-700'];

    public const EDUCATION = ['D3' => 'D3', 'S1' => 'S1 / D4', 'S2' => 'S2', 'S3' => 'S3'];

    protected function casts(): array
    {
        return ['gpa' => 'float', 'test_score' => 'float', 'interview_score' => 'float'];
    }

    public function opening(): BelongsTo
    {
        return $this->belongsTo(JobOpening::class, 'job_opening_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ApplicationLog::class)->orderByDesc('id');
    }

    public function stageLabel(): string
    {
        return self::STAGES[$this->stage] ?? $this->stage;
    }

    public function stageColor(): string
    {
        return self::COLORS[$this->stage] ?? '';
    }

    public function isClosed(): bool
    {
        return in_array($this->stage, ['hired', 'rejected'], true);
    }

    public function nextStage(): ?string
    {
        $order = array_keys(self::STAGES);
        $i = array_search($this->stage, $order, true);

        return $this->isClosed() ? null : ($order[$i + 1] ?? null);
    }
}
