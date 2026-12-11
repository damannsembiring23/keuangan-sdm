<?php

namespace App\Support;

use App\Models\JobApplication;
use App\Models\PayrollRun;
use App\Models\TuitionBill;
use App\Models\User;

class AppTasks
{
    public static function labels(): array
    {
        return [
            'installments' => ['pengajuan cicilan menunggu', 'finance.bills'],
            'payroll' => ['penggajian menunggu tindakan', 'hr.payroll'],
            'applicants' => ['lamaran baru belum diseleksi', 'hr.applications'],
            'my_bills' => ['angsuran UKT jatuh tempo ≤ 14 hari', 'me.bills'],
        ];
    }

    public static function counts(User $user): array
    {
        $c = [];
        if ($user->can('finance.manage')) {
            $c['installments'] = TuitionBill::where('installment_status', 'requested')->count();
        }
        if ($user->can('finance.approve')) {
            $c['payroll'] = PayrollRun::whereIn('status', ['draft', 'approved'])->count();
        } elseif ($user->can('hr.manage')) {
            $c['payroll'] = PayrollRun::where('status', 'draft')->count();
        }
        if ($user->can('hr.manage')) {
            $c['applicants'] = JobApplication::where('stage', 'applied')->count();
        }
        if ($user->can('bills.own') && $user->student) {
            $c['my_bills'] = \App\Models\BillInstallment::whereHas('bill', fn ($q) => $q->where('student_id', $user->student->id)->whereIn('status', ['unpaid', 'partial']))
                ->whereRaw('amount + fine > paid_amount')->whereDate('due_on', '<=', now()->addDays(14))->count();
        }

        return $c;
    }
}
