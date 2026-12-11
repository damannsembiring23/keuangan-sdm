<?php

namespace App\Livewire\Finance;

use App\Livewire\Core\ResourceManager;
use App\Models\CashAccount;

class AccountManager extends ResourceManager
{
    protected function model(): string
    {
        return CashAccount::class;
    }

    protected function heading(): string
    {
        return 'Rekening kas & bank';
    }

    protected function permission(): string
    {
        return 'finance.manage';
    }

    protected function editPermission(): ?string
    {
        return 'finance.approve';
    }

    protected function toolbar(): ?string
    {
        return 'livewire.finance.partials.categories-link';
    }

    protected function searchable(): array
    {
        return ['name', 'account_number'];
    }

    protected function defaultSort(): string
    {
        return 'id';
    }

    protected function columns(): array
    {
        return ['name' => ['label' => 'Nama'], 'kind' => ['label' => 'Jenis'], 'account_number' => ['label' => 'No. rekening'], 'opening_balance' => ['label' => 'Saldo awal', 'format' => 'money']];
    }

    protected function fields(): array
    {
        return [
            'name' => ['label' => 'Nama', 'rules' => ['required', 'string', 'max:100']],
            'kind' => ['label' => 'Jenis', 'type' => 'select', 'options' => ['cash' => 'Kas tunai', 'bank' => 'Rekening bank'], 'default' => 'bank', 'rules' => ['required', 'in:cash,bank']],
            'account_number' => ['label' => 'Nomor rekening', 'rules' => ['nullable', 'string', 'max:40']],
            'opening_balance' => ['label' => 'Saldo awal', 'type' => 'number', 'default' => 0, 'rules' => ['required', 'integer']],
        ];
    }
}
