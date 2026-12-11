<?php

namespace App\Livewire\Finance;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\StudyProgram;
use App\Models\TuitionBill;
use App\Services\TuitionService;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Staf keuangan: daftar tagihan UKT, saringan, pengajuan cicilan, hitung denda. */
class Bills extends Component
{
    use HandlesBusinessRules, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $term = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $prodi = '';

    #[Url]
    public bool $requests = false;

    public function updating($name): void
    {
        $this->resetPage();
    }

    public function applyFines(TuitionService $service): void
    {
        $this->authorizePermission('finance.manage');
        $n = $service->applyFines();
        $this->dispatch('notify', message: $n ? $n.' angsuran terlambat dikenai denda.' : 'Tidak ada angsuran baru yang terlambat.');
    }

    public function render()
    {
        $terms = TuitionBill::distinct()->orderByDesc('term')->pluck('term');
        $base = TuitionBill::query()
            ->when($this->term !== '', fn ($q) => $q->where('term', $this->term))
            ->when($this->prodi !== '', fn ($q) => $q->whereHas('student', fn ($s) => $s->where('study_program_id', $this->prodi)));

        return view('livewire.finance.bills', [
            'rows' => (clone $base)->with('student.studyProgram', 'installments')
                ->when($this->search !== '', fn ($q) => $q->whereHas('student', fn ($s) => $s->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($this->search).'%'])->orWhere('nim', 'like', $this->search.'%'))->orWhere('number', $this->search))
                ->when($this->status === 'overdue', fn ($q) => $q->whereIn('status', ['unpaid', 'partial'])->whereHas('installments', fn ($i) => $i->whereDate('due_on', '<', now()->toDateString())->whereRaw('amount + fine > paid_amount')),
                    fn ($q) => $q->when($this->status !== '', fn ($w) => $w->where('status', $this->status)))
                ->when($this->requests, fn ($q) => $q->where('installment_status', 'requested'))
                ->orderByRaw("case installment_status when 'requested' then 0 else 1 end")->orderByDesc('id')->paginate(25),
            'summary' => [
                'billed' => (int) (clone $base)->where('status', '!=', 'void')->sum('base_amount') - (int) (clone $base)->where('status', '!=', 'void')->sum('discount'),
                'paid' => (int) (clone $base)->sum('paid_amount'),
                'count' => (clone $base)->where('status', '!=', 'void')->count(),
                'requests' => TuitionBill::where('installment_status', 'requested')->count(),
            ],
            'terms' => $terms,
            'programs' => StudyProgram::orderBy('name')->pluck('name', 'id'),
        ])->layout('components.layouts.app')->title('Tagihan UKT');
    }
}
