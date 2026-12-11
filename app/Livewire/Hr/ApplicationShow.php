<?php

namespace App\Livewire\Hr;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\JobApplication;
use App\Services\RecruitmentService;
use Livewire\Component;

class ApplicationShow extends Component
{
    use HandlesBusinessRules;

    public JobApplication $application;

    public string $note = '';

    public string $score = '';

    public array $hire = ['nip' => '', 'position' => '', 'base_salary' => '', 'join_date' => '', 'ptkp' => 'TK0'];

    public function mount(JobApplication $application): void
    {
        $this->authorizePermission('hr.manage');
        $this->application = $application;
        $this->hire['position'] = $application->opening->title;
        $this->hire['join_date'] = now()->addMonth()->startOfMonth()->toDateString();
    }

    public function advance(RecruitmentService $service): void
    {
        $this->move($service, $this->application->nextStage());
    }

    public function reject(RecruitmentService $service): void
    {
        $this->move($service, 'rejected');
    }

    private function move(RecruitmentService $service, ?string $to): void
    {
        $this->authorizePermission('hr.manage');
        if ($to && $this->attempt(fn () => $service->move($this->application->fresh(), auth()->user(), $to, $this->note ?: null, $this->score === '' ? null : (float) $this->score) ?? true, 'Tahap diperbarui: '.JobApplication::STAGES[$to].'.')) {
            $this->reset('note', 'score');
        }
    }

    public function hireNow(RecruitmentService $service): void
    {
        $this->authorizePermission('hr.manage');
        $this->validate(['hire.nip' => ['required', 'string', 'max:30'], 'hire.position' => ['required', 'string', 'max:100'], 'hire.base_salary' => ['required', 'integer', 'min:1'], 'hire.join_date' => ['required', 'date'], 'hire.ptkp' => ['required']],
            [], ['hire.nip' => 'NIP', 'hire.position' => 'jabatan', 'hire.base_salary' => 'gaji pokok', 'hire.join_date' => 'tanggal mulai']);
        $this->attempt(fn () => $service->hire($this->application->fresh(), auth()->user(), $this->hire), 'Pelamar diterima dan tercatat sebagai pegawai.');
    }

    public function render()
    {
        $a = $this->application->fresh(['user', 'opening', 'logs.user']);

        return view('livewire.hr.application-show', ['a' => $a, 'next' => $a->nextStage()])->layout('components.layouts.app')->title('Pelamar '.$a->user->name);
    }
}
