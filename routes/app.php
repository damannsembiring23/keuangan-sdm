<?php

use App\Http\Controllers\FinanceDocumentController as Doc;
use App\Http\Controllers\JobsController;
use App\Livewire\Finance;
use App\Livewire\Hr;
use App\Livewire\Me;
use App\Livewire\Public\Apply;
use Illuminate\Support\Facades\Route;

Route::get('/lowongan', [JobsController::class, 'index'])->name('public.jobs');
Route::get('/lowongan/{slug}', [JobsController::class, 'show'])->name('public.job');
Route::get('/lowongan/{opening:slug}/lamar', Apply::class)->middleware('throttle:30,1')->name('public.apply');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/tagihan-saya', Me\MyBills::class)->middleware('permission:bills.own')->name('me.bills');
    Route::get('/slip-gaji', Me\MyPayslips::class)->middleware('permission:payslips.own')->name('me.payslips');
    Route::get('/lamaran-saya', Me\MyApplications::class)->middleware('permission:jobs.apply')->name('me.applications');
    Route::get('/bukti-bayar/{payment}', [Doc::class, 'receipt'])->name('receipts.show');
    Route::get('/slip-gaji/{payslip}.pdf', [Doc::class, 'payslip'])->name('payslips.pdf');

    Route::prefix('keuangan')->middleware('permission:finance.manage')->group(function () {
        Route::get('/tagihan', Finance\Bills::class)->name('finance.bills');
        Route::get('/tagihan.xlsx', [Doc::class, 'bills'])->name('finance.bills.export');
        Route::get('/tagihan/{bill}', Finance\BillShow::class)->name('finance.bill');
        Route::get('/terbitkan-tagihan', Finance\Generate::class)->name('finance.generate');
        Route::get('/beasiswa', Finance\ScholarshipManager::class)->name('finance.scholarships');
        Route::get('/penerima-beasiswa', Finance\Awards::class)->name('finance.awards');
        Route::get('/mahasiswa', Finance\StudentManager::class)->name('finance.students');
        Route::get('/kas', Finance\CashBook::class)->name('finance.cash');
        Route::get('/kas.xlsx', [Doc::class, 'cash'])->name('finance.cash.export');
        Route::get('/kas/{transaction}/bukti', [Doc::class, 'attachment'])->name('cash.attachment');
        Route::get('/laporan', Finance\Report::class)->name('finance.report');
        Route::get('/laporan.pdf', [Doc::class, 'report'])->name('finance.report.pdf');
        Route::get('/rekening', Finance\AccountManager::class)->name('finance.accounts');
        Route::get('/kategori', Finance\CategoryManager::class)->name('finance.categories');
    });

    Route::prefix('sdm')->group(function () {
        Route::get('/penggajian', Hr\PayrollIndex::class)->middleware('permission:hr.manage|finance.approve')->name('hr.payroll');
        Route::get('/penggajian/{run}', Hr\PayrollShow::class)->middleware('permission:hr.manage|finance.approve')->name('hr.payroll.show');
        Route::get('/penggajian/{run}/transfer.xlsx', [Doc::class, 'payrollBank'])->name('hr.payroll.bank');
        Route::get('/penggajian/{run}/rekap.xlsx', [Doc::class, 'payrollRecap'])->name('hr.payroll.recap');
        Route::middleware('permission:hr.manage')->group(function () {
            Route::get('/pegawai', Hr\EmployeeManager::class)->name('hr.employees');
            Route::get('/lowongan', Hr\OpeningManager::class)->name('hr.openings');
            Route::get('/pelamar', Hr\Applications::class)->name('hr.applications');
            Route::get('/pelamar/{application}', Hr\ApplicationShow::class)->name('hr.application');
            Route::get('/pelamar/{application}/cv', [Doc::class, 'cv'])->name('hr.cv');
        });
    });
});
