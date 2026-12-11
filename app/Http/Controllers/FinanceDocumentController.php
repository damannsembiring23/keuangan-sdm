<?php

namespace App\Http\Controllers;

use App\Livewire\Finance\Report;
use App\Models\BillPayment;
use App\Models\CashTransaction;
use App\Models\JobApplication;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\TuitionBill;
use App\Support\CampusInfo;
use App\Support\ExcelExport;
use App\Support\Format;
use App\Support\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Bukti bayar, slip gaji, CV pelamar, dan ekspor laporan. */
class FinanceDocumentController extends Controller
{
    public function receipt(Request $request, BillPayment $payment)
    {
        $payment->load('bill.student.studyProgram', 'installment', 'receiver');
        $user = $request->user();
        abort_unless($user->can('finance.manage') || $payment->bill->student->user_id === $user->id, 403);
        $bill = $payment->bill;

        return view('print.receipt', [
            'campus' => CampusInfo::get(),
            'title' => 'BUKTI PEMBAYARAN UKT',
            'number' => $payment->number,
            'rows' => ['Tanggal' => $payment->paid_at->format('d/m/Y H:i'), 'NIM' => $bill->student->nim, 'Nama' => $bill->student->name, 'Semester' => $bill->term, 'Tagihan' => $bill->number],
            'items' => array_values(array_filter([
                [$bill->installments()->count() > 1 ? 'UKT angsuran ke-'.$payment->installment->seq : 'UKT '.$bill->term, $payment->amount - (int) $payment->installment->fine],
                $payment->installment->fine ? ['Denda keterlambatan', (int) $payment->installment->fine] : null,
            ])),
            'total' => $payment->amount,
            'payments' => [['method' => $payment->method->label(), 'amount' => $payment->amount, 'reference' => $payment->reference]],
            'footer' => 'Sisa tagihan: '.Format::rupiah($bill->outstanding()).'. Simpan bukti ini.',
            'auto' => $request->boolean('auto'),
        ]);
    }

    public function payslip(Request $request, Payslip $payslip)
    {
        $payslip->load('employee', 'run');
        $user = $request->user();
        $own = $payslip->employee->user_id === $user->id && $payslip->run->status === 'paid';
        abort_unless($own || $user->canAny(['hr.manage', 'finance.approve']), 403);

        return Pdf::stream('pdf.payslip', ['s' => $payslip, 'e' => $payslip->employee, 'campus' => CampusInfo::get()], 'slip-gaji-'.$payslip->run->period.'-'.$payslip->employee->nip.'.pdf', 'A5', 'landscape');
    }

    public function cv(Request $request, JobApplication $application)
    {
        abort_unless($request->user()->can('hr.manage') || $application->user_id === $request->user()->id, 403);
        abort_unless(Storage::disk('local')->exists($application->cv_path), 404);

        return Storage::disk('local')->response($application->cv_path, $application->cv_name);
    }

    public function attachment(Request $request, CashTransaction $transaction)
    {
        abort_unless($request->user()->can('finance.manage') && $transaction->attachment_path && Storage::disk('local')->exists($transaction->attachment_path), 404);

        return Storage::disk('local')->response($transaction->attachment_path);
    }

    public function bills(Request $request)
    {
        abort_unless($request->user()->can('finance.manage'), 403);
        $rows = TuitionBill::with('student.studyProgram', 'scholarship', 'installments')
            ->when($request->filled('term'), fn ($q) => $q->where('term', $request->query('term')))
            ->when($request->filled('status') && $request->query('status') !== 'overdue', fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('prodi'), fn ($q) => $q->whereHas('student', fn ($s) => $s->where('study_program_id', $request->query('prodi'))))
            ->orderBy('term')->orderBy('id')->get()
            ->map(fn (TuitionBill $b) => [$b->number, $b->student->nim, $b->student->name, $b->student->studyProgram->name, $b->term, $b->base_amount, $b->discount, $b->scholarship?->name, $b->totalFine(), $b->paid_amount, $b->outstanding(), $b->statusLabel(), $b->installments->count()]);

        return ExcelExport::download('tagihan-ukt-'.now()->format('Ymd').'.xlsx', ['Nomor', 'NIM', 'Nama', 'Prodi', 'Semester', 'UKT', 'Beasiswa', 'Nama beasiswa', 'Denda', 'Dibayar', 'Sisa', 'Status', 'Angsuran'], $rows, 'Tagihan UKT');
    }

    public function cash(Request $request)
    {
        abort_unless($request->user()->can('finance.manage'), 403);
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month')) ? $request->query('month') : now()->format('Y-m');
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01');
        $rows = CashTransaction::with('account', 'category')->whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])->orderBy('date')->orderBy('id')->get()
            ->map(fn ($t) => [$t->date->format('d/m/Y'), $t->number, $t->description, $t->category->name, $t->account->name, $t->direction === 'in' ? $t->amount : null, $t->direction === 'out' ? $t->amount : null, $t->reference]);

        return ExcelExport::download('buku-kas-'.$month.'.xlsx', ['Tanggal', 'Nomor', 'Uraian', 'Kategori', 'Rekening', 'Masuk', 'Keluar', 'Referensi'], $rows, 'Buku kas '.$start->translatedFormat('F Y'));
    }

    public function report(Request $request)
    {
        abort_unless($request->user()->can('finance.manage'), 403);
        $from = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('from')) ? $request->query('from') : now()->startOfYear()->format('Y-m');
        $to = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('to')) ? $request->query('to') : now()->format('Y-m');

        return Pdf::stream('pdf.finance-report', Report::data($from, $to) + ['campus' => CampusInfo::get()], 'laporan-keuangan-'.$from.'-'.$to.'.pdf');
    }

    public function payrollBank(Request $request, PayrollRun $run)
    {
        abort_unless($request->user()->canAny(['hr.manage', 'finance.approve']), 403);
        $rows = $run->payslips()->with('employee')->get()->map(fn ($s) => [$s->employee->bank_name, $s->employee->bank_account, $s->employee->name, $s->net, 'Gaji '.$run->label()]);

        return ExcelExport::download('transfer-gaji-'.$run->period.'.xlsx', ['Bank', 'No. rekening', 'Nama penerima', 'Jumlah', 'Berita'], $rows, 'Daftar transfer gaji '.$run->label());
    }

    public function payrollRecap(Request $request, PayrollRun $run)
    {
        abort_unless($request->user()->canAny(['hr.manage', 'finance.approve']), 403);
        $rows = $run->payslips()->with('employee')->get()->map(function ($s) {
            $find = fn (string $k, string $prefix) => collect($s->lines[$k])->first(fn ($l) => str_starts_with($l[0], $prefix))[1] ?? 0;

            return [$s->employee->nip, $s->employee->name, $s->employee->position, $find('earnings', 'Gaji pokok'), $find('earnings', 'Tunjangan jabatan') + $find('earnings', 'Tunjangan fungsional') + $find('earnings', 'Tunjangan transport'),
                $find('earnings', 'Honor') + $find('earnings', 'Lembur'), $s->gross, $find('deductions', 'BPJS Kesehatan'), $find('deductions', 'BPJS Ketenagakerjaan JHT') + $find('deductions', 'BPJS Ketenagakerjaan JP'), $find('deductions', 'PPh 21'), $s->other_deduction, $s->net];
        });

        return ExcelExport::download('rekap-gaji-'.$run->period.'.xlsx', ['NIP', 'Nama', 'Jabatan', 'Gaji pokok', 'Tunjangan', 'Honor/lembur', 'Bruto', 'BPJS Kes', 'BPJS TK', 'PPh 21', 'Potongan lain', 'Neto'], $rows, 'Rekap gaji '.$run->label());
    }
}
