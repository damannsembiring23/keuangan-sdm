<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Employee;
use App\Models\JobApplication;
use App\Models\JobOpening;
use App\Models\User;
use App\Support\NumberGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** Rekrutmen: lowongan publik → lamaran → seleksi berkas → tes → wawancara → penawaran → diterima (jadi pegawai). */
class RecruitmentService
{
    public function apply(JobOpening $opening, User $user, array $data, UploadedFile $cv): JobApplication
    {
        if (! $opening->isOpen()) {
            throw new BusinessRuleException('Lowongan ini sudah ditutup.');
        }
        if (JobApplication::where('job_opening_id', $opening->id)->where('user_id', $user->id)->exists()) {
            throw new BusinessRuleException('Anda sudah melamar lowongan ini.');
        }
        if ($opening->kind === 'dosen' && ! in_array($data['education'], ['S2', 'S3'], true)) {
            throw new BusinessRuleException('Lowongan dosen mensyaratkan pendidikan minimal S2.');
        }

        return DB::transaction(function () use ($opening, $user, $data, $cv) {
            $app = JobApplication::create([
                'number' => NumberGenerator::yearly('LMR', now()->year),
                'job_opening_id' => $opening->id, 'user_id' => $user->id,
                'phone' => $data['phone'], 'education' => $data['education'], 'institution' => $data['institution'],
                'gpa' => ($data['gpa'] ?? null) ?: null, 'experience_years' => (int) ($data['experience_years'] ?? 0),
                'cover_letter' => trim($data['cover_letter']),
                'cv_path' => $cv->store('recruitment/'.$opening->id, 'local'), 'cv_name' => $cv->getClientOriginalName(),
            ]);
            $app->logs()->create(['stage' => 'applied', 'note' => 'Lamaran dikirim.', 'user_id' => $user->id]);
            if (! $user->hasRole('pelamar')) {
                $user->assignRole('pelamar');
            }

            return $app;
        });
    }

    /** Pindahkan ke tahap berikutnya atau tolak. Nilai tes/wawancara wajib sebelum lanjut dari tahap itu. */
    public function move(JobApplication $app, User $hr, string $to, ?string $note, ?float $score = null): void
    {
        if ($app->isClosed()) {
            throw new BusinessRuleException('Lamaran ini sudah selesai diproses.');
        }
        if ($to === 'hired') {
            throw new BusinessRuleException('Gunakan tombol "Terima sebagai pegawai" untuk tahap akhir.');
        }
        if ($to !== 'rejected' && $to !== $app->nextStage()) {
            throw new BusinessRuleException('Tahap harus berurutan: '.$app->stageLabel().' → '.JobApplication::STAGES[$app->nextStage()].'.');
        }
        if ($to === 'rejected' && blank($note)) {
            throw new BusinessRuleException('Tulis alasan tidak lolos (tidak ditampilkan ke pelamar).');
        }
        if ($score !== null && ($score < 0 || $score > 100)) {
            throw new BusinessRuleException('Nilai 0–100.');
        }
        $attrs = ['stage' => $to];
        if ($app->stage === 'test' && $to !== 'rejected') {
            $attrs['test_score'] = $score ?? throw new BusinessRuleException('Isi nilai tes tertulis sebelum lanjut ke wawancara.');
        }
        if ($app->stage === 'interview' && $to !== 'rejected') {
            $attrs['interview_score'] = $score ?? throw new BusinessRuleException('Isi nilai wawancara sebelum memberi penawaran.');
        }
        DB::transaction(function () use ($app, $attrs, $to, $note, $hr) {
            $app->update($attrs);
            $app->logs()->create(['stage' => $to, 'note' => $note, 'user_id' => $hr->id]);
        });
    }

    public function hire(JobApplication $app, User $hr, array $data): Employee
    {
        if ($app->stage !== 'offered') {
            throw new BusinessRuleException('Pelamar harus sudah menerima penawaran.');
        }
        $opening = $app->opening;
        $hired = $opening->applications()->where('stage', 'hired')->count();
        if ($hired >= $opening->quota) {
            throw new BusinessRuleException('Kuota lowongan ('.$opening->quota.' orang) sudah terpenuhi.');
        }
        if (Employee::where('nip', $data['nip'])->exists()) {
            throw new BusinessRuleException('NIP '.$data['nip'].' sudah dipakai.');
        }

        return DB::transaction(function () use ($app, $hr, $data, $opening) {
            $employee = Employee::create([
                'user_id' => $app->user_id, 'nip' => $data['nip'], 'name' => $app->user->name, 'kind' => $opening->kind,
                'position' => $data['position'], 'unit' => $opening->unit, 'join_date' => $data['join_date'], 'status' => 'active',
                'base_salary' => (int) $data['base_salary'], 'ptkp' => $data['ptkp'] ?? 'TK0',
                'sks_rate' => $opening->kind === 'dosen' ? (int) config('kampus.payroll.default_sks_rate') : 0,
                'overtime_rate' => $opening->kind === 'tendik' ? (int) config('kampus.payroll.default_overtime_rate') : 0,
            ]);
            $app->update(['stage' => 'hired', 'employee_id' => $employee->id]);
            $app->logs()->create(['stage' => 'hired', 'note' => 'Diterima sebagai '.$data['position'].', mulai '.$data['join_date'].'.', 'user_id' => $hr->id]);
            $app->user->assignRole('pegawai');

            return $employee;
        });
    }
}
