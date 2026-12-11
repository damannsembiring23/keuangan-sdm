<?php

namespace App\Livewire\Finance;

use App\Livewire\Core\ResourceManager;
use App\Models\CashCategory;
use Illuminate\Validation\Rule;

class CategoryManager extends ResourceManager
{
    protected function model(): string
    {
        return CashCategory::class;
    }

    protected function heading(): string
    {
        return 'Kategori transaksi';
    }

    protected function subheading(): ?string
    {
        return 'Kode UKT dan GAJI dipakai pencatatan otomatis; jangan diubah.';
    }

    protected function permission(): string
    {
        return 'finance.manage';
    }

    protected function editPermission(): ?string
    {
        return 'finance.approve';
    }

    protected function searchable(): array
    {
        return ['code', 'name'];
    }

    protected function defaultSort(): string
    {
        return 'code';
    }

    protected function columns(): array
    {
        return ['code' => ['label' => 'Kode'], 'name' => ['label' => 'Nama'], 'direction' => ['label' => 'Arah']];
    }

    public function cell(\Illuminate\Database\Eloquent\Model $row, string $key, array $column): string
    {
        return $key === 'direction' ? ($row->direction === 'in' ? 'Masuk' : 'Keluar') : parent::cell($row, $key, $column);
    }

    protected function fields(): array
    {
        return [
            'code' => ['label' => 'Kode', 'rules' => ['required', 'alpha_dash', 'max:20', Rule::unique('cash_categories', 'code')->ignore($this->editingId)]],
            'name' => ['label' => 'Nama', 'rules' => ['required', 'string', 'max:100']],
            'direction' => ['label' => 'Arah', 'type' => 'select', 'options' => ['in' => 'Masuk', 'out' => 'Keluar'], 'default' => 'out', 'rules' => ['required', 'in:in,out']],
        ];
    }
}
