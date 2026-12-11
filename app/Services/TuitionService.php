<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\BillInstallment;
use App\Models\CashCategory;
use App\Models\Student;
use App\Models\StudentScholarship;
use App\Models\TuitionBill;
use App\Models\User;
use App\Support\Format;
use App\Support\NumberGenerator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Tagihan UKT: terbit per semester, potongan beasiswa, cicilan, denda keterlambatan, pembayaran. */
class TuitionService
{
    public function __construct(private CashService $cash) {}

    public function rateFor(Student $student): int
    {
        if ($student->status === 'leave') {
            return (int) config('kampus.leave_fee');
        }

        return (int) (config('kampus.ukt_rates')[$student->ukt_group] ?? 0);
    }

    /** Terbitkan tagihan semester untuk semua mahasiswa aktif/cuti yang belum punya. */
    public function generate(string $term, Carbon $dueOn): int
    {
        if ($dueOn->isPast()) {
            throw new BusinessRuleException('Batas bayar harus setelah hari ini.');
        }
        $created = 0;
        $students = Student::whereIn('status', ['active', 'leave'])->whereDoesntHave('bills', fn ($q) => $q->where('term', $term))->get();
        foreach ($students as $s) {
            DB::transaction(function () use ($s, $term, $dueOn, &$created) {
                $base = $this->rateFor($s);
                $award = $s->status === 'active' ? StudentScholarship::with('scholarship')->where('student_id', $s->id)->where('term', $term)->first() : null;
                $discount = $award?->scholarship->is_active ? $award->scholarship->discountFor($base) : 0;
                $bill = TuitionBill::create([
                    'number' => NumberGenerator::yearly('UKT', (int) $dueOn->year, 5),
                    'student_id' => $s->id, 'term' => $term, 'base_amount' => $base, 'discount' => $discount,
                    'scholarship_id' => $discount ? $award->scholarship_id : null, 'due_on' => $dueOn->toDateString(),
                    'status' => $base - $discount === 0 ? 'paid' : 'unpaid',
                ]);
                $bill->installments()->create(['seq' => 1, 'amount' => $base - $discount, 'due_on' => $dueOn->toDateString(), 'paid_at' => $base - $discount === 0 ? now() : null]);
                $created++;
            });
        }

        return $created;
    }

    public function requestInstallment(TuitionBill $bill, User $user, int $count, string $reason): void
    {
        if ($bill->student->user_id !== $user->id) {
            throw new BusinessRuleException('Hanya mahasiswa pemilik tagihan yang bisa mengajukan cicilan.');
        }
        if ($bill->paid_amount > 0 || $bill->status !== 'unpaid') {
            throw new BusinessRuleException('Cicilan hanya bisa diajukan sebelum ada pembayaran.');
        }
        if (in_array($bill->installment_status, ['requested', 'approved'], true)) {
            throw new BusinessRuleException('Pengajuan cicilan sudah ada.');
        }
        if ($count < 2 || $count > (int) config('kampus.max_installments')) {
            throw new BusinessRuleException('Cicilan 2 sampai '.config('kampus.max_installments').' kali.');
        }
        if ($bill->due_on->lt(now()->startOfDay())) {
            throw new BusinessRuleException('Batas bayar sudah lewat; hubungi bagian keuangan.');
        }
        if (mb_strlen(trim($reason)) < 20) {
            throw new BusinessRuleException('Jelaskan alasan pengajuan cicilan (minimal 20 karakter).');
        }
        $bill->update(['installment_status' => 'requested', 'installment_count' => $count, 'installment_reason' => trim($reason), 'installment_note' => null]);
    }

    public function decideInstallment(TuitionBill $bill, bool $approve, ?string $note): void
    {
        if ($bill->installment_status !== 'requested') {
            throw new BusinessRuleException('Tidak ada pengajuan cicilan yang menunggu.');
        }
        if (! $approve) {
            if (blank($note)) {
                throw new BusinessRuleException('Tulis alasan penolakan.');
            }
            $bill->update(['installment_status' => 'rejected', 'installment_note' => $note]);

            return;
        }
        if ($bill->paid_amount > 0) {
            throw new BusinessRuleException('Tagihan sudah dibayar sebagian.');
        }
        DB::transaction(function () use ($bill, $note) {
            $total = $bill->netAmount();
            $n = $bill->installment_count;
            $part = intdiv($total, $n);
            $bill->installments()->delete();
            for ($i = 1; $i <= $n; $i++) {
                $bill->installments()->create([
                    'seq' => $i,
                    'amount' => $i === $n ? $total - $part * ($n - 1) : $part,
                    'due_on' => $bill->due_on->copy()->addMonthsNoOverflow($i - 1)->toDateString(),
                ]);
            }
            $bill->update(['installment_status' => 'approved', 'installment_note' => $note ?: null]);
        });
    }

    /** Bayar satu angsuran (loket: tunai/transfer). QRIS lewat QrisPaymentService. */
    public function pay(BillInstallment $inst, PaymentMethod $method, ?string $reference, ?int $userId): void
    {
        if ($method === PaymentMethod::Transfer && blank($reference)) {
            throw new BusinessRuleException('Isi nomor referensi transfer.');
        }
        DB::transaction(function () use ($inst, $method, $reference, $userId) {
            $inst = BillInstallment::lockForUpdate()->findOrFail($inst->id);
            $this->applyPayment($inst, $inst->amountDue(), $method->value, $reference, $userId);
        });
    }

    /** Dipanggil di dalam transaksi (loket atau QRIS). */
    public function applyPayment(BillInstallment $inst, int $amount, string $method, ?string $reference, ?int $userId): void
    {
        if (! $inst->isPayable()) {
            throw new BusinessRuleException($inst->amountDue() === 0 ? 'Angsuran ini sudah lunas.' : 'Lunasi angsuran sebelumnya lebih dulu.');
        }
        if ($amount !== $inst->amountDue()) {
            throw new BusinessRuleException('Angsuran dibayar penuh sebesar '.Format::rupiah($inst->amountDue()).'.');
        }
        $bill = $inst->bill;
        $payment = $bill->payments()->create([
            'number' => NumberGenerator::paymentNumber(), 'bill_installment_id' => $inst->id, 'method' => $method,
            'amount' => $amount, 'reference' => $reference, 'received_by' => $userId, 'paid_at' => now(),
        ]);
        $inst->update(['paid_amount' => $inst->paid_amount + $amount, 'paid_at' => now()]);
        $bill->refreshStatus();
        $this->cash->post(CashService::accountFor($method), CashCategory::code('UKT'), $amount, now(),
            'UKT '.$bill->term.' · '.$bill->student->nim.' '.$bill->student->name.($bill->installments()->count() > 1 ? ' (angsuran '.$inst->seq.')' : ''),
            $payment->number, $payment, $userId);
    }

    /** Denda keterlambatan sekali per angsuran yang lewat batas. */
    public function applyFines(): int
    {
        $fee = (int) config('kampus.late_fee');
        $n = 0;
        BillInstallment::with('bill')->where('fine', 0)->whereDate('due_on', '<', now()->toDateString())
            ->whereColumn('paid_amount', '<', 'amount')->whereHas('bill', fn ($q) => $q->whereIn('status', ['unpaid', 'partial']))
            ->each(function (BillInstallment $i) use ($fee, &$n) {
                $i->update(['fine' => $fee]);
                $i->bill->refreshStatus();
                $n++;
            });

        return $n;
    }

    public function waiveFine(BillInstallment $inst): void
    {
        if ($inst->fine === 0 || $inst->paid_at) {
            throw new BusinessRuleException('Tidak ada denda yang bisa dihapus pada angsuran ini.');
        }
        $inst->update(['fine' => 0]);
        $inst->bill->refreshStatus();
    }

    public function void(TuitionBill $bill, string $note): void
    {
        if ($bill->paid_amount > 0) {
            throw new BusinessRuleException('Tagihan yang sudah dibayar tidak bisa dibatalkan.');
        }
        if (blank($note)) {
            throw new BusinessRuleException('Tulis alasan pembatalan.');
        }
        $bill->update(['status' => 'void', 'installment_note' => 'Dibatalkan: '.$note]);
    }
}
