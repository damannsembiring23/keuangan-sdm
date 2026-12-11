<?php

namespace App\Livewire\Me;

use App\Models\Payslip;
use Livewire\Component;

class MyPayslips extends Component
{
    public function render()
    {
        $employee = auth()->user()->employee ?? abort(403, 'Akun Anda belum terhubung ke data pegawai.');

        return view('livewire.me.my-payslips', [
            'employee' => $employee,
            'slips' => Payslip::with('run')->where('employee_id', $employee->id)->whereHas('run', fn ($q) => $q->where('status', 'paid'))->orderByDesc('id')->get(),
        ])->layout('components.layouts.app')->title('Slip gaji');
    }
}
