<?php

namespace App\Livewire\Hr;

use App\Livewire\Core\ResourceManager;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Validation\Rule;

class EmployeeManager extends ResourceManager
{
    protected function model(): string
    {
        return Employee::class;
    }

    protected function heading(): string
    {
        return 'Pegawai';
    }

    protected function subheading(): ?string
    {
        return 'Komponen gaji tetap per bulan. Perubahan berlaku untuk draf penggajian setelah "Hitung ulang".';
    }

    protected function permission(): string
    {
        return 'hr.manage';
    }

    protected function searchable(): array
    {
        return ['nip', 'name', 'position', 'unit'];
    }

    protected function defaultSort(): string
    {
        return 'name';
    }

    protected function columns(): array
    {
        return ['nip' => ['label' => 'NIP'], 'name' => ['label' => 'Nama'], 'kind' => ['label' => 'Jenis'], 'position' => ['label' => 'Jabatan'], 'unit' => ['label' => 'Unit'], 'base_salary' => ['label' => 'Gaji pokok', 'format' => 'money'], 'status' => ['label' => 'Status']];
    }

    public function cell(\Illuminate\Database\Eloquent\Model $row, string $key, array $column): string
    {
        return match ($key) {
            'kind' => Employee::KINDS[$row->kind] ?? $row->kind,
            'status' => $row->status === 'active' ? 'Aktif' : 'Nonaktif',
            default => parent::cell($row, $key, $column),
        };
    }

    protected function fields(): array
    {
        return [
            'nip' => ['label' => 'NIP', 'rules' => ['required', 'string', 'max:30', Rule::unique('employees', 'nip')->ignore($this->editingId)]],
            'name' => ['label' => 'Nama', 'rules' => ['required', 'string', 'max:150']],
            'kind' => ['label' => 'Jenis', 'type' => 'select', 'options' => Employee::KINDS, 'default' => 'tendik', 'rules' => ['required', 'in:dosen,tendik']],
            'position' => ['label' => 'Jabatan', 'rules' => ['required', 'string', 'max:100']],
            'unit' => ['label' => 'Unit kerja', 'rules' => ['required', 'string', 'max:100']],
            'join_date' => ['label' => 'Mulai bekerja', 'type' => 'date', 'rules' => ['required', 'date']],
            'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['active' => 'Aktif', 'inactive' => 'Nonaktif'], 'default' => 'active', 'rules' => ['required', 'in:active,inactive']],
            'ptkp' => ['label' => 'Status PTKP', 'type' => 'select', 'options' => array_combine(array_keys(Employee::PTKP), array_keys(Employee::PTKP)), 'default' => 'TK0', 'rules' => ['required', 'in:'.implode(',', array_keys(Employee::PTKP))]],
            'base_salary' => ['label' => 'Gaji pokok', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0']],
            'position_allowance' => ['label' => 'Tunjangan jabatan', 'type' => 'number', 'default' => 0, 'rules' => ['required', 'integer', 'min:0']],
            'functional_allowance' => ['label' => 'Tunjangan fungsional', 'type' => 'number', 'default' => 0, 'rules' => ['required', 'integer', 'min:0']],
            'transport_allowance' => ['label' => 'Tunjangan transport', 'type' => 'number', 'default' => 0, 'rules' => ['required', 'integer', 'min:0']],
            'sks_rate' => ['label' => 'Honor per SKS lebih (dosen)', 'type' => 'number', 'default' => config('kampus.payroll.default_sks_rate'), 'rules' => ['required', 'integer', 'min:0']],
            'overtime_rate' => ['label' => 'Upah lembur per jam (tendik)', 'type' => 'number', 'default' => config('kampus.payroll.default_overtime_rate'), 'rules' => ['required', 'integer', 'min:0']],
            'bank_name' => ['label' => 'Bank', 'rules' => ['nullable', 'string', 'max:50']],
            'bank_account' => ['label' => 'No. rekening', 'rules' => ['nullable', 'string', 'max:40']],
            'npwp' => ['label' => 'NPWP', 'rules' => ['nullable', 'string', 'max:30']],
        ];
    }

    protected function afterSave(\Illuminate\Database\Eloquent\Model $model, array $data, bool $created): void
    {
        if (! $model->user_id) {
            $user = User::firstOrCreate(['email' => strtolower(preg_replace('/\W/', '', $model->nip)).'@pegawai.kampus.test'], ['name' => $model->name, 'password' => 'Pegawai'.$model->nip, 'is_active' => true]);
            $user->assignRole('pegawai');
            $model->update(['user_id' => $user->id]);
        }
    }
}
