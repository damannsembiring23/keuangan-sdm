<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Finance\BillShow;
use App\Livewire\Finance\Generate;
use App\Livewire\Me\MyBills;
use App\Models\CashTransaction;
use App\Models\Scholarship;
use App\Models\StudentScholarship;
use App\Models\TuitionBill;
use App\Services\TuitionService;
use Carbon\Carbon;
use Livewire\Livewire;

class TuitionTest extends FinanceTestCase
{
    private function svc(): TuitionService
    {
        return app(TuitionService::class);
    }

    public function test_terbit_tagihan_dengan_beasiswa_dan_biaya_cuti(): void
    {
        $a = $this->student('A1', 3);
        $b = $this->student('B1', 5);
        $c = $this->student('C1', 2, 'leave');
        $d = $this->student('D1', 1, 'graduated');
        StudentScholarship::create(['student_id' => $b->id, 'scholarship_id' => Scholarship::create(['name' => 'Prestasi', 'kind' => 'percent', 'value' => 50])->id, 'term' => '2026/2027 Genap']);

        Livewire::actingAs($this->fin)->test(Generate::class)->set('term', '2026/2027 Genap')->set('dueOn', now()->addMonth()->toDateString())
            ->assertSee('Terbitkan 3 tagihan')->call('generate')->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], '3 tagihan'));

        $this->assertSame(5500000, TuitionBill::where('student_id', $a->id)->value('base_amount'));
        $bb = TuitionBill::where('student_id', $b->id)->first();
        $this->assertSame([8500000, 4250000, 4250000], [(int) $bb->base_amount, (int) $bb->discount, $bb->outstanding()]);
        $this->assertSame(750000, (int) TuitionBill::where('student_id', $c->id)->value('base_amount'));
        $this->assertFalse(TuitionBill::where('student_id', $d->id)->exists());
        $this->assertSame(0, $this->svc()->generate('2026/2027 Genap', now()->addMonth()), 'Tidak dobel');
    }

    public function test_cicilan_diajukan_disetujui_dan_dibayar_berurutan(): void
    {
        $s = $this->student();
        $this->svc()->generate('2026/2027 Genap', Carbon::parse(now()->addDays(10)->toDateString()));
        $bill = TuitionBill::firstOrFail();

        Livewire::actingAs($s->user)->test(MyBills::class)->set('requestBillId', $bill->id)->set('count', 5)->set('reason', 'Alasan yang cukup panjang untuk diajukan.')->call('requestInstallment')
            ->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], '2 sampai 3'))
            ->set('count', 3)->call('requestInstallment');
        $this->assertSame('requested', $bill->fresh()->installment_status);

        Livewire::actingAs($this->fin)->test(BillShow::class, ['bill' => $bill])->call('decide', true);
        $insts = $bill->fresh()->installments;
        $this->assertSame([1833333, 1833333, 1833334], $insts->pluck('amount')->map(fn ($v) => (int) $v)->all());
        $this->assertSame($bill->due_on->copy()->addMonthsNoOverflow(2)->toDateString(), $insts[2]->due_on->toDateString());

        try {
            $this->svc()->pay($insts[1], PaymentMethod::Cash, null, $this->fin->id);
            $this->fail('Harus berurutan');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('sebelumnya', $e->getMessage());
        }
        Livewire::actingAs($this->fin)->test(BillShow::class, ['bill' => $bill])->set('method', 'transfer')->call('pay', $insts[0]->id)
            ->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'referensi'))
            ->set('reference', 'TRF001')->call('pay', $insts[0]->id)->assertDispatched('print-receipt');
        $this->assertSame('partial', $bill->fresh()->status);
        $tx = CashTransaction::firstOrFail();
        $this->assertSame([1833333, 'in', $this->bank->id], [(int) $tx->amount, $tx->direction, $tx->cash_account_id]);
        $this->actingAs($s->user)->get(route('receipts.show', $bill->payments()->first()))->assertOk()->assertSee('BUKTI PEMBAYARAN UKT');
    }

    public function test_qris_mahasiswa_melunasi_dan_tercatat_di_kas(): void
    {
        $s = $this->student();
        $this->svc()->generate('2026/2027 Genap', now()->addDays(10));
        $inst = TuitionBill::firstOrFail()->installments()->first();

        Livewire::actingAs($s->user)->test(MyBills::class)->call('pay', $inst->id)->call('startQris')->call('simulateQris')->assertDispatched('print-receipt');
        $bill = TuitionBill::firstOrFail();
        $this->assertSame('paid', $bill->status);
        $this->assertSame('qris', $bill->payments()->first()->method->value);
        $this->assertSame(5500000, (int) CashTransaction::where('direction', 'in')->sum('amount'));
    }

    public function test_denda_keterlambatan_sekali_dan_bisa_dihapus_kepala(): void
    {
        $s = $this->student();
        $this->svc()->generate('2026/2027 Genap', now()->addDays(3));
        $this->travel(5)->days();
        $this->assertSame(1, $this->svc()->applyFines());
        $this->assertSame(0, $this->svc()->applyFines());
        $inst = TuitionBill::firstOrFail()->installments()->first();
        $this->assertSame(5500000 + 100000, $inst->amountDue());

        Livewire::actingAs($this->fin)->test(BillShow::class, ['bill' => $inst->bill])->call('waive', $inst->id)->assertForbidden();
        Livewire::actingAs($this->head)->test(BillShow::class, ['bill' => $inst->bill])->call('waive', $inst->id);
        $this->assertSame(5500000, $inst->fresh()->amountDue());
    }

    public function test_cicilan_ditolak_tanpa_alasan_dan_tagihan_dibatalkan(): void
    {
        $s = $this->student();
        $this->svc()->generate('2026/2027 Genap', now()->addDays(10));
        $bill = TuitionBill::firstOrFail();
        $this->svc()->requestInstallment($bill, $s->user, 2, 'Penghasilan orang tua sedang menurun drastis.');
        Livewire::actingAs($this->fin)->test(BillShow::class, ['bill' => $bill])->call('decide', false)->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'alasan'))
            ->set('note', 'Kuota cicilan semester ini penuh')->call('decide', false);
        $this->assertSame('rejected', $bill->fresh()->installment_status);

        Livewire::actingAs($this->head)->test(BillShow::class, ['bill' => $bill])->set('note', 'Mengundurkan diri')->call('void');
        $this->assertSame('void', $bill->fresh()->status);
    }

    public function test_mahasiswa_lain_tidak_bisa_melihat_bukti_bayar(): void
    {
        $s = $this->student();
        $other = $this->student('X9');
        $this->svc()->generate('2026/2027 Genap', now()->addDays(10));
        $bill = TuitionBill::where('student_id', $s->id)->first();
        $this->svc()->pay($bill->installments()->first(), PaymentMethod::Cash, null, $this->fin->id);
        $this->actingAs($other->user)->get(route('receipts.show', $bill->payments()->first()))->assertForbidden();
        $this->actingAs($other->user)->get(route('finance.bills'))->assertForbidden();
    }
}
