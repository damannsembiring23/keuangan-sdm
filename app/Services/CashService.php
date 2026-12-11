<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\CashAccount;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Support\NumberGenerator;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/** Buku kas & bank: semua uang masuk dan keluar tercatat di sini, otomatis maupun manual. */
class CashService
{
    public function post(CashAccount $account, CashCategory $category, int $amount, CarbonInterface $date, string $description, ?string $reference = null, ?Model $source = null, ?int $userId = null): CashTransaction
    {
        if ($amount <= 0) {
            throw new BusinessRuleException('Jumlah harus lebih dari nol.');
        }
        if ($date->isFuture() && ! $date->isToday()) {
            throw new BusinessRuleException('Tanggal transaksi tidak boleh di masa depan.');
        }
        if ($category->direction === 'out' && $account->balance() < $amount) {
            throw new BusinessRuleException('Saldo '.$account->name.' tidak cukup (sisa '.\App\Support\Format::rupiah($account->balance()).').');
        }
        $prefix = $category->direction === 'in' ? 'KM' : 'KK';

        return CashTransaction::create([
            'number' => $prefix.$date->format('ym').'-'.sprintf('%05d', NumberGenerator::next('cash:'.$prefix, $date->format('Ym'))),
            'date' => $date->toDateString(),
            'cash_account_id' => $account->id,
            'cash_category_id' => $category->id,
            'direction' => $category->direction,
            'amount' => $amount,
            'description' => $description,
            'reference' => $reference,
            'source_type' => $source?->getMorphClass(),
            'source_id' => $source?->getKey(),
            'created_by' => $userId,
        ]);
    }

    /** Hapus transaksi manual (bukan dari pembayaran UKT/gaji) pada bulan berjalan. */
    public function delete(CashTransaction $tx): void
    {
        if ($tx->source_type) {
            throw new BusinessRuleException('Transaksi otomatis dari pembayaran UKT atau gaji tidak bisa dihapus di sini.');
        }
        if ($tx->date->format('Ym') !== now()->format('Ym')) {
            throw new BusinessRuleException('Hanya transaksi bulan berjalan yang bisa dihapus; buat jurnal koreksi untuk bulan sebelumnya.');
        }
        $tx->delete();
    }

    public static function accountFor(string $method): CashAccount
    {
        $name = $method === 'cash' ? config('kampus.cash_account') : config('kampus.bank_account');

        return CashAccount::where('name', $name)->first() ?? CashAccount::orderBy('id')->firstOrFail();
    }
}
