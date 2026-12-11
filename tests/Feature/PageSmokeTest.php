<?php

namespace Tests\Feature;

use App\Models\Thesis;
use App\Models\User;
use App\Support\Navigation;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Semua halaman terbuka tanpa error untuk setiap akun contoh, dengan data contoh lengkap. */
class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        config(['kampus.demo' => true]);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_setiap_menu_terbuka_untuk_setiap_akun_contoh(): void
    {
        foreach (array_keys(config('kampus.quick_accounts')) as $email) {
            $user = User::where('email', $email)->firstOrFail();
            $this->actingAs($user);
            foreach (Navigation::visibleFor($user) as $items) {
                foreach ($items as $item) {
                    $response = $this->followingRedirects()->get(route($item['route']));
                    $this->assertSame(200, $response->status(), "{$email} → {$item['route']}: ".($response->exception?->getMessage() ?? ''));
                }
            }
            $this->get('/dashboard')->assertOk();
        }
    }

    public function test_halaman_detail_dan_dokumen(): void
    {
        $fin = User::where('email', 'keuangan@kampus.test')->first();
        foreach (\App\Models\TuitionBill::take(15)->get() as $b) {
            $this->actingAs($fin)->get(route('finance.bill', $b))->assertOk();
        }
        foreach (\App\Models\BillPayment::take(5)->get() as $p) {
            $this->actingAs($fin)->get(route('receipts.show', $p))->assertOk();
        }
        $head = User::where('email', 'kabag.keuangan@kampus.test')->first();
        foreach (\App\Models\PayrollRun::all() as $r) {
            $this->actingAs($head)->get(route('hr.payroll.show', $r))->assertOk();
            $this->actingAs($head)->get(route('payslips.pdf', $r->payslips()->first()))->assertOk();
        }
        $hr = User::where('email', 'sdm@kampus.test')->first();
        foreach (\App\Models\JobApplication::all() as $a) {
            $this->actingAs($hr)->get(route('hr.application', $a))->assertOk();
        }
        $this->actingAs($fin)->get(route('finance.report.pdf'))->assertOk();
        $this->actingAs($fin)->get(route('finance.cash.export'))->assertOk();
        $this->actingAs($fin)->get(route('finance.bills.export'))->assertOk();
        $this->actingAs(User::where('email', 'dosen@kampus.test')->first())->get(route('me.payslips'))->assertOk()->assertSee('November 2026');
    }

    public function test_website_publik(): void
    {
        auth()->logout();
        $this->get('/')->assertOk()->assertSee('Biaya kuliah per semester');
        $this->get('/lowongan')->assertOk()->assertSee('Dosen Tetap');
        $this->get('/lowongan/dosen-tetap-informatika-2027')->assertOk();
        $this->get('/lowongan/dosen-tetap-informatika-2027/lamar')->assertOk()->assertSee('Akun pelamar');
        $this->get('/sitemap.xml')->assertOk()->assertSee('lowongan');
    }
}
