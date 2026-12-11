<?php

namespace App\Livewire\Finance;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\Student;
use App\Models\StudentScholarship;
use App\Models\TuitionBill;
use App\Services\TuitionService;
use Carbon\Carbon;
use Livewire\Component;

/** Terbitkan tagihan UKT satu semester untuk semua mahasiswa aktif dan cuti. */
class Generate extends Component
{
    use HandlesBusinessRules;

    public string $term = '';

    public string $dueOn = '';

    public function mount(): void
    {
        // Semester berikutnya yang biasanya ditagih: Agu–Jan → Genap, Feb–Jul → Ganjil.
        $m = now()->month;
        $y = $m >= 8 ? now()->year : now()->year - 1;
        $this->term = ($m >= 8 || $m === 1) ? $y.'/'.($y + 1).' Genap' : now()->year.'/'.(now()->year + 1).' Ganjil';
        $this->dueOn = now()->addWeeks(3)->toDateString();
    }

    public function generate(TuitionService $service): void
    {
        $this->authorizePermission('finance.manage');
        $this->validate(['term' => ['required', 'regex:/^\d{4}\/\d{4} (Ganjil|Genap)$/'], 'dueOn' => ['required', 'date']], ['term.regex' => 'Format semester: 2026/2027 Ganjil'], ['dueOn' => 'batas bayar', 'term' => 'semester']);
        $n = $this->attempt(fn () => $service->generate($this->term, Carbon::parse($this->dueOn)));
        if ($n !== null) {
            $this->dispatch('notify', message: $n ? $n.' tagihan '.$this->term.' terbit.' : 'Semua mahasiswa sudah punya tagihan '.$this->term.'.');
        }
    }

    public function render(TuitionService $service)
    {
        $students = Student::whereIn('status', ['active', 'leave'])->get();
        $pending = $students->filter(fn ($s) => ! TuitionBill::where('student_id', $s->id)->where('term', $this->term)->exists());
        $awards = StudentScholarship::with('scholarship')->where('term', $this->term)->get()->keyBy('student_id');
        $gross = $pending->sum(fn ($s) => $service->rateFor($s));
        $disc = $pending->sum(fn ($s) => $s->status === 'active' && isset($awards[$s->id]) ? $awards[$s->id]->scholarship->discountFor($service->rateFor($s)) : 0);

        return view('livewire.finance.generate', [
            'pending' => $pending->count(),
            'leave' => $pending->where('status', 'leave')->count(),
            'awards' => $pending->filter(fn ($s) => isset($awards[$s->id]))->count(),
            'gross' => $gross, 'disc' => $disc,
            'byGroup' => $pending->where('status', 'active')->countBy('ukt_group')->sortKeys(),
        ])->layout('components.layouts.app')->title('Terbitkan tagihan');
    }
}
