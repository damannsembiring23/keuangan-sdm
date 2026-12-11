<?php

namespace Tests\Feature;

use App\Livewire\Hr\ApplicationShow;
use App\Livewire\Public\Apply;
use App\Models\Employee;
use App\Models\JobApplication;
use App\Models\JobOpening;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

class RecruitmentTest extends FinanceTestCase
{
    private JobOpening $opening;

    protected function setUp(): void
    {
        parent::setUp();
        $this->opening = JobOpening::create(['slug' => 'staf-keuangan', 'title' => 'Staf Keuangan', 'kind' => 'tendik', 'unit' => 'Keuangan', 'quota' => 1,
            'opens_on' => now()->subDay()->toDateString(), 'closes_on' => now()->addWeek()->toDateString(), 'is_published' => true, 'description' => 'Deskripsi', 'requirements' => "S1 Akuntansi\nTeliti"]);
    }

    private function applyAsGuest(string $email = 'baru@contoh.test'): JobApplication
    {
        Livewire::test(Apply::class, ['opening' => $this->opening])
            ->set('account', ['name' => 'Pelamar Baru', 'email' => $email, 'password' => 'Rahasia123'])
            ->set('form.phone', '0813')->set('form.institution', 'Universitas X')->set('form.gpa', '3.5')
            ->set('form.cover_letter', str_repeat('Saya tertarik dengan posisi ini. ', 5))
            ->set('cv', UploadedFile::fake()->create('cv.pdf', 200, 'application/pdf'))
            ->call('submit')->assertRedirect(route('me.applications'));

        return JobApplication::latest('id')->firstOrFail();
    }

    public function test_halaman_lowongan_publik_dan_lamar_dengan_akun_baru(): void
    {
        $this->get(route('public.jobs'))->assertOk()->assertSee('Staf Keuangan');
        $this->get(route('public.job', 'staf-keuangan'))->assertOk()->assertSee('Teliti')->assertSee('Lamar sekarang');
        $app = $this->applyAsGuest();
        $this->assertTrue($app->user->hasRole('pelamar'));
        $this->assertAuthenticatedAs($app->user);
        $this->get(route('me.applications'))->assertOk()->assertSee('Lamaran masuk');
        Livewire::test(Apply::class, ['opening' => $this->opening])->assertSee('sudah melamar');
    }

    public function test_dosen_wajib_s2_dan_lowongan_tutup(): void
    {
        $this->opening->update(['kind' => 'dosen']);
        Livewire::test(Apply::class, ['opening' => $this->opening])
            ->set('account', ['name' => 'A', 'email' => 'a@contoh.test', 'password' => 'Rahasia123'])->set('form.education', 'S1')
            ->set('form.phone', '0813')->set('form.institution', 'U')->set('form.cover_letter', str_repeat('x', 120))
            ->set('cv', UploadedFile::fake()->create('cv.pdf', 200, 'application/pdf'))->call('submit')
            ->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'minimal S2'));

        $this->opening->update(['closes_on' => now()->subDay()->toDateString()]);
        $this->get(route('public.apply', $this->opening))->assertOk()->assertSee('sudah ditutup');
    }

    public function test_tahap_berurutan_nilai_wajib_lalu_diterima_jadi_pegawai(): void
    {
        $app = $this->applyAsGuest();
        $c = Livewire::actingAs($this->hr)->test(ApplicationShow::class, ['application' => $app]);
        $c->call('reject')->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'alasan'));
        $c->call('advance')->call('advance');
        $this->assertSame('test', $app->fresh()->stage);
        $c->call('advance')->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'nilai tes'));
        $c->set('score', '82')->call('advance')->set('score', '88')->call('advance');
        $app->refresh();
        $this->assertSame(['offered', 82.0, 88.0], [$app->stage, $app->test_score, $app->interview_score]);

        $c->set('hire', ['nip' => '2027010001', 'position' => 'Staf Keuangan', 'base_salary' => '4100000', 'join_date' => '2027-01-02', 'ptkp' => 'TK0'])->call('hireNow');
        $emp = Employee::where('nip', '2027010001')->firstOrFail();
        $this->assertSame($app->user_id, $emp->user_id);
        $this->assertTrue($app->user->fresh()->hasRole('pegawai'));
        $this->assertSame('hired', $app->fresh()->stage);
        $this->assertSame(6, $app->logs()->count());

        $this->actingAs($this->hr)->get(route('hr.cv', $app))->assertOk();
        $this->actingAs($this->fin)->get(route('hr.applications'))->assertForbidden();
    }
}
