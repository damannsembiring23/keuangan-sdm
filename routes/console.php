<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Denda keterlambatan UKT: jalankan harian (Windows: Task Scheduler → php artisan schedule:run tiap menit).
Artisan::command('keuangan:denda', function (App\Services\TuitionService $service) {
    $this->info($service->applyFines().' angsuran terlambat dikenai denda.');
})->purpose('Kenakan denda pada angsuran UKT yang lewat jatuh tempo');

Illuminate\Support\Facades\Schedule::command('keuangan:denda')->dailyAt('01:00');
