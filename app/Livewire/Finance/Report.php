<?php

namespace App\Livewire\Finance;

use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\TuitionBill;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Laporan arus kas per kategori dan rekap piutang UKT. */
class Report extends Component
{
    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function mount(): void
    {
        $this->from = $this->from ?: now()->subMonths(5)->format('Y-m');
        $this->to = $this->to ?: now()->format('Y-m');
    }

    public static function data(string $from, string $to): array
    {
        $start = Carbon::createFromFormat('Y-m-d', $from.'-01')->startOfMonth();
        $end = Carbon::createFromFormat('Y-m-d', $to.'-01')->endOfMonth();
        if ($end->lt($start)) {
            [$start, $end] = [$end->copy()->startOfMonth(), $start->copy()->endOfMonth()];
        }
        $rows = CashTransaction::with('category')->whereBetween('date', [$start->toDateString(), $end->toDateString()])->get();
        $byCat = $rows->groupBy(fn ($t) => $t->direction.'|'.$t->category->name)->map->sum('amount')->sortDesc();
        $months = [];
        for ($m = $start->copy(); $m->lte($end); $m->addMonth()) {
            $key = $m->format('Y-m');
            $set = $rows->filter(fn ($t) => $t->date->format('Y-m') === $key);
            $months[] = ['label' => $m->translatedFormat('M Y'), 'in' => (int) $set->where('direction', 'in')->sum('amount'), 'out' => (int) $set->where('direction', 'out')->sum('amount')];
        }
        $opening = CashAccount::all()->sum(fn ($a) => $a->balance($start->copy()->subDay()->toDateString()));

        return [
            'start' => $start, 'end' => $end,
            'in' => $byCat->filter(fn ($v, $k) => str_starts_with($k, 'in|'))->mapWithKeys(fn ($v, $k) => [substr($k, 3) => $v]),
            'out' => $byCat->filter(fn ($v, $k) => str_starts_with($k, 'out|'))->mapWithKeys(fn ($v, $k) => [substr($k, 4) => $v]),
            'months' => $months,
            'opening' => $opening,
            'receivable' => TuitionBill::whereIn('status', ['unpaid', 'partial'])->get()->groupBy('term')->map(fn ($bills) => ['count' => $bills->count(), 'amount' => $bills->sum(fn ($b) => $b->outstanding())])->sortKeysDesc(),
        ];
    }

    public function render()
    {
        return view('livewire.finance.report', self::data($this->from, $this->to))->layout('components.layouts.app')->title('Laporan keuangan');
    }
}
