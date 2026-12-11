<?php

namespace App\Livewire\Finance;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\CashAccount;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Services\CashService;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/** Buku kas & bank: semua transaksi, saldo per rekening, input transaksi manual. */
class CashBook extends Component
{
    use HandlesBusinessRules, WithFileUploads, WithPagination;

    #[Url]
    public string $month = '';

    #[Url]
    public string $account = '';

    #[Url]
    public string $direction = '';

    public bool $showForm = false;

    public array $form = ['date' => '', 'cash_account_id' => '', 'cash_category_id' => '', 'amount' => '', 'description' => '', 'reference' => ''];

    public $attachment = null;

    public function mount(): void
    {
        $this->month = $this->month ?: now()->format('Y-m');
        $this->form['date'] = now()->toDateString();
    }

    public function updating($name): void
    {
        if (in_array($name, ['month', 'account', 'direction'], true)) {
            $this->resetPage();
        }
    }

    public function save(CashService $service): void
    {
        $this->authorizePermission('finance.manage');
        $this->validate([
            'form.date' => ['required', 'date'], 'form.cash_account_id' => ['required', 'exists:cash_accounts,id'], 'form.cash_category_id' => ['required', 'exists:cash_categories,id'],
            'form.amount' => ['required', 'integer', 'min:1'], 'form.description' => ['required', 'string', 'max:250'], 'form.reference' => ['nullable', 'string', 'max:100'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ], [], ['form.cash_account_id' => 'rekening', 'form.cash_category_id' => 'kategori', 'form.amount' => 'jumlah', 'form.description' => 'uraian', 'attachment' => 'bukti']);
        $tx = $this->attempt(fn () => $service->post(CashAccount::find($this->form['cash_account_id']), CashCategory::find($this->form['cash_category_id']), (int) $this->form['amount'],
            Carbon::parse($this->form['date']), $this->form['description'], $this->form['reference'] ?: null, null, auth()->id()), 'Transaksi dicatat.');
        if ($tx) {
            if ($this->attachment) {
                $tx->update(['attachment_path' => $this->attachment->store('cash/'.$tx->date->format('Y-m'), 'local')]);
            }
            $this->reset('attachment', 'showForm');
            $this->form = array_merge($this->form, ['amount' => '', 'description' => '', 'reference' => '']);
        }
    }

    public function delete(int $id, CashService $service): void
    {
        $this->authorizePermission('finance.approve');
        $this->attempt(fn () => $service->delete(CashTransaction::findOrFail($id)) ?? true, 'Transaksi dihapus.');
    }

    public function render()
    {
        $start = Carbon::createFromFormat('Y-m-d', $this->month.'-01')->startOfMonth();
        $q = CashTransaction::with('account', 'category', 'creator')->whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->when($this->account !== '', fn ($w) => $w->where('cash_account_id', $this->account))
            ->when($this->direction !== '', fn ($w) => $w->where('direction', $this->direction));

        return view('livewire.finance.cash-book', [
            'rows' => (clone $q)->orderByDesc('date')->orderByDesc('id')->paginate(30),
            'in' => (int) (clone $q)->where('direction', 'in')->sum('amount'),
            'out' => (int) (clone $q)->where('direction', 'out')->sum('amount'),
            'accounts' => CashAccount::orderBy('id')->get(),
            'categories' => CashCategory::orderBy('direction')->orderBy('name')->get(),
        ])->layout('components.layouts.app')->title('Buku kas & bank');
    }
}
