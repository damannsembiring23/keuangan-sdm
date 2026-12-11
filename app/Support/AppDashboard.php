<?php

namespace App\Support;

use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\JobApplication;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\TuitionBill;
use App\Models\User;

class AppDashboard
{
    public static function data(User $user): array
    {
        $d = [];
        if ($user->can('bills.own') && $user->student) {
            $d['bills'] = TuitionBill::with('installments')->where('student_id', $user->student->id)->whereIn('status', ['unpaid', 'partial'])->get();
        }
        if ($user->can('payslips.own') && $user->employee) {
            $d['last_slip'] = Payslip::with('run')->where('employee_id', $user->employee->id)->whereHas('run', fn ($q) => $q->where('status', 'paid'))->latest('id')->first();
        }
        if ($user->can('jobs.apply')) {
            $d['applications'] = JobApplication::with('opening')->where('user_id', $user->id)->latest('id')->take(3)->get();
        }
        if ($user->can('finance.manage')) {
            $month = now()->startOfMonth()->toDateString();
            $d['finance'] = [
                'balance' => CashAccount::all()->sum(fn ($a) => $a->balance()),
                'in' => (int) CashTransaction::where('direction', 'in')->where('date', '>=', $month)->sum('amount'),
                'out' => (int) CashTransaction::where('direction', 'out')->where('date', '>=', $month)->sum('amount'),
                'receivable' => TuitionBill::whereIn('status', ['unpaid', 'partial'])->get()->sum(fn ($b) => $b->outstanding()),
            ];
            $d['recent'] = CashTransaction::with('category')->latest('id')->take(6)->get();
        }
        if ($user->canAny(['hr.manage', 'finance.approve'])) {
            $d['runs'] = PayrollRun::withSum('payslips as total_net', 'net')->whereIn('status', ['draft', 'approved'])->orderBy('period')->get();
        }

        return $d;
    }
}
