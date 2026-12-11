<?php

namespace App\Livewire\Hr;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\PayrollRun;
use App\Services\PayrollService;
use Livewire\Component;

class PayrollIndex extends Component
{
    use HandlesBusinessRules;

    public string $period = '';

    public function mount(): void
    {
        $this->period = now()->format('Y-m');
    }

    public function create(PayrollService $service)
    {
        $this->authorizePermission('hr.manage');
        $run = $this->attempt(fn () => $service->createRun($this->period, auth()->user()), 'Draf penggajian dibuat.');
        if ($run) {
            return $this->redirectRoute('hr.payroll.show', $run, navigate: true);
        }
    }

    public function render()
    {
        return view('livewire.hr.payroll-index', [
            'runs' => PayrollRun::withCount('payslips')->withSum('payslips as total_net', 'net')->withSum('payslips as total_gross', 'gross')->orderByDesc('period')->get(),
        ])->layout('components.layouts.app')->title('Penggajian');
    }
}
