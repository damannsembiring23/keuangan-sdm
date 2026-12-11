<?php

namespace App\Livewire\Hr;

use App\Livewire\Core\ResourceManager;
use App\Models\Employee;
use App\Models\JobOpening;
use Illuminate\Support\Str;

class OpeningManager extends ResourceManager
{
    protected function model(): string
    {
        return JobOpening::class;
    }

    protected function heading(): string
    {
        return 'Lowongan';
    }

    protected function subheading(): ?string
    {
        return 'Lowongan yang diterbitkan tampil di halaman publik "Lowongan kerja" selama masa pendaftaran.';
    }

    protected function permission(): string
    {
        return 'hr.manage';
    }

    protected function searchable(): array
    {
        return ['title', 'unit'];
    }

    protected function defaultSort(): string
    {
        return 'closes_on';
    }

    protected function columns(): array
    {
        return ['title' => ['label' => 'Posisi'], 'kind' => ['label' => 'Jenis'], 'unit' => ['label' => 'Unit'], 'closes_on' => ['label' => 'Ditutup', 'format' => 'date'], 'applicants' => ['label' => 'Pelamar', 'sortable' => false], 'is_published' => ['label' => 'Tayang', 'format' => 'bool']];
    }

    public function cell(\Illuminate\Database\Eloquent\Model $row, string $key, array $column): string
    {
        return match ($key) {
            'kind' => $row->kindLabel(),
            'applicants' => (string) $row->applications()->count(),
            default => parent::cell($row, $key, $column),
        };
    }

    protected function fields(): array
    {
        return [
            'title' => ['label' => 'Posisi', 'rules' => ['required', 'string', 'max:150']],
            'kind' => ['label' => 'Jenis', 'type' => 'select', 'options' => Employee::KINDS, 'default' => 'tendik', 'rules' => ['required', 'in:dosen,tendik']],
            'unit' => ['label' => 'Unit kerja', 'rules' => ['required', 'string', 'max:100']],
            'quota' => ['label' => 'Kebutuhan (orang)', 'type' => 'number', 'default' => 1, 'rules' => ['required', 'integer', 'between:1,50']],
            'opens_on' => ['label' => 'Dibuka', 'type' => 'date', 'rules' => ['required', 'date']],
            'closes_on' => ['label' => 'Ditutup', 'type' => 'date', 'rules' => ['required', 'date', 'after_or_equal:form.opens_on']],
            'description' => ['label' => 'Deskripsi pekerjaan', 'type' => 'textarea', 'rules' => ['required', 'string', 'max:5000']],
            'requirements' => ['label' => 'Persyaratan (satu per baris)', 'type' => 'textarea', 'rules' => ['required', 'string', 'max:5000']],
            'is_published' => ['label' => 'Terbitkan', 'type' => 'checkbox', 'default' => false, 'rules' => ['boolean']],
        ];
    }

    protected function beforeSave(array $data): array
    {
        if ($this->editingId === null) {
            $data['slug'] = Str::slug($data['title']).'-'.Str::lower(Str::random(5));
        }

        return $data;
    }
}
