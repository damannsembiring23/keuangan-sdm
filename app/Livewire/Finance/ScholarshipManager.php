<?php

namespace App\Livewire\Finance;

use App\Livewire\Core\ResourceManager;
use App\Models\Scholarship;

class ScholarshipManager extends ResourceManager
{
    protected function model(): string
    {
        return Scholarship::class;
    }

    protected function heading(): string
    {
        return 'Beasiswa';
    }

    protected function permission(): string
    {
        return 'finance.manage';
    }

    protected function searchable(): array
    {
        return ['name', 'sponsor'];
    }

    protected function defaultSort(): string
    {
        return 'name';
    }

    protected function toolbar(): ?string
    {
        return 'livewire.finance.partials.awards-link';
    }

    protected function columns(): array
    {
        return ['name' => ['label' => 'Beasiswa'], 'sponsor' => ['label' => 'Pemberi'], 'value' => ['label' => 'Potongan'], 'is_active' => ['label' => 'Aktif', 'format' => 'bool']];
    }

    public function cell(\Illuminate\Database\Eloquent\Model $row, string $key, array $column): string
    {
        return $key === 'value' ? $row->valueLabel() : parent::cell($row, $key, $column);
    }

    protected function fields(): array
    {
        return [
            'name' => ['label' => 'Nama beasiswa', 'rules' => ['required', 'string', 'max:120']],
            'sponsor' => ['label' => 'Pemberi', 'rules' => ['nullable', 'string', 'max:120']],
            'kind' => ['label' => 'Jenis potongan', 'type' => 'select', 'options' => ['percent' => 'Persen dari UKT', 'fixed' => 'Nominal tetap'], 'default' => 'percent', 'rules' => ['required', 'in:percent,fixed']],
            'value' => ['label' => 'Nilai (persen atau rupiah)', 'type' => 'number', 'rules' => ['required', 'integer', 'min:1', ($this->form['kind'] ?? 'percent') === 'percent' ? 'max:100' : 'max:100000000']],
            'is_active' => ['label' => 'Aktif', 'type' => 'checkbox', 'default' => true, 'rules' => ['boolean']],
        ];
    }
}
