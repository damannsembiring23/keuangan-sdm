<?php

namespace App\Livewire\Finance;

use App\Livewire\Core\ResourceManager;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Validation\Rule;

class StudentManager extends ResourceManager
{
    protected function model(): string
    {
        return Student::class;
    }

    protected function heading(): string
    {
        return 'Mahasiswa';
    }

    protected function subheading(): ?string
    {
        return 'Data dasar untuk penagihan. Akun portal mahasiswa dibuat otomatis (NIM@student.kampus.test, kata sandi awal = NIM).';
    }

    protected function permission(): string
    {
        return 'finance.manage';
    }

    protected function relations(): array
    {
        return ['studyProgram'];
    }

    protected function searchable(): array
    {
        return ['nim', 'name'];
    }

    protected function defaultSort(): string
    {
        return 'nim';
    }

    protected function columns(): array
    {
        return ['nim' => ['label' => 'NIM'], 'name' => ['label' => 'Nama'], 'studyProgram.name' => ['label' => 'Prodi'], 'entry_year' => ['label' => 'Angkatan'], 'ukt_group' => ['label' => 'UKT'], 'status' => ['label' => 'Status']];
    }

    public function cell(\Illuminate\Database\Eloquent\Model $row, string $key, array $column): string
    {
        return $key === 'status' ? (Student::STATUSES[$row->status] ?? $row->status) : parent::cell($row, $key, $column);
    }

    protected function fields(): array
    {
        return [
            'nim' => ['label' => 'NIM', 'rules' => ['required', 'string', 'max:20', Rule::unique('students', 'nim')->ignore($this->editingId)]],
            'name' => ['label' => 'Nama', 'rules' => ['required', 'string', 'max:150']],
            'study_program_id' => ['label' => 'Program studi', 'type' => 'select', 'options' => StudyProgram::orderBy('name')->get()->pluck('full_name', 'id')->all(), 'rules' => ['required', 'exists:study_programs,id']],
            'entry_year' => ['label' => 'Angkatan', 'type' => 'number', 'default' => now()->year, 'rules' => ['required', 'integer', 'between:2000,2100']],
            'ukt_group' => ['label' => 'Kelompok UKT', 'type' => 'select', 'options' => collect(config('kampus.ukt_rates'))->mapWithKeys(fn ($r, $g) => [$g => 'Kelompok '.$g.' · '.\App\Support\Format::rupiah($r)])->all(), 'default' => 3, 'rules' => ['required', 'integer', 'between:1,5']],
            'status' => ['label' => 'Status', 'type' => 'select', 'options' => Student::STATUSES, 'default' => 'active', 'rules' => ['required', 'in:'.implode(',', array_keys(Student::STATUSES))]],
        ];
    }

    protected function afterSave(\Illuminate\Database\Eloquent\Model $model, array $data, bool $created): void
    {
        if (! $model->user_id) {
            $user = User::firstOrCreate(['email' => strtolower($model->nim).'@student.kampus.test'], ['name' => $model->name, 'password' => $model->nim, 'is_active' => true]);
            $user->assignRole('mahasiswa');
            $model->update(['user_id' => $user->id]);
        }
    }
}
