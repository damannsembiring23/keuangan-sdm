<?php

namespace App\Livewire\Hr;

use App\Models\JobApplication;
use App\Models\JobOpening;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Papan seleksi pelamar per tahap. */
class Applications extends Component
{
    #[Url(as: 'lowongan')]
    public string $opening = '';

    public function render()
    {
        $openings = JobOpening::withCount('applications')->orderByDesc('closes_on')->get();
        $apps = JobApplication::with('user', 'opening')->when($this->opening !== '', fn ($q) => $q->where('job_opening_id', $this->opening))->orderBy('created_at')->get();

        return view('livewire.hr.applications', [
            'openings' => $openings,
            'columns' => collect(JobApplication::STAGES)->map(fn ($label, $stage) => ['label' => $label, 'items' => $apps->where('stage', $stage)->values()]),
        ])->layout('components.layouts.app')->title('Pelamar');
    }
}
