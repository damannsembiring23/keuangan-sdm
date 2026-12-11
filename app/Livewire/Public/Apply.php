<?php

namespace App\Livewire\Public;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\JobApplication;
use App\Models\JobOpening;
use App\Models\User;
use App\Services\RecruitmentService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Formulir lamaran publik. Pelamar baru sekaligus membuat akun untuk memantau status. */
class Apply extends Component
{
    use HandlesBusinessRules, WithFileUploads;

    public JobOpening $opening;

    public array $account = ['name' => '', 'email' => '', 'password' => ''];

    public array $form = ['phone' => '', 'education' => 'S1', 'institution' => '', 'gpa' => '', 'experience_years' => '0', 'cover_letter' => ''];

    public $cv = null;

    public function mount(JobOpening $opening): void
    {
        abort_unless($opening->is_published, 404);
        $this->opening = $opening;
        if ($opening->kind === 'dosen') {
            $this->form['education'] = 'S2';
        }
    }

    public function submit(RecruitmentService $service)
    {
        $rules = [
            'form.phone' => ['required', 'string', 'max:20'], 'form.education' => ['required', 'in:'.implode(',', array_keys(JobApplication::EDUCATION))],
            'form.institution' => ['required', 'string', 'max:150'], 'form.gpa' => ['nullable', 'numeric', 'between:0,4'], 'form.experience_years' => ['required', 'integer', 'between:0,50'],
            'form.cover_letter' => ['required', 'string', 'min:100', 'max:5000'], 'cv' => ['required', 'file', 'mimes:pdf', 'max:'.config('kampus.max_upload_kb')],
        ];
        if (! auth()->check()) {
            $rules += ['account.name' => ['required', 'string', 'max:150'], 'account.email' => ['required', 'email', 'max:150', 'unique:users,email'], 'account.password' => ['required', Password::min(8)->letters()->numbers()]];
        }
        $this->validate($rules, ['account.email.unique' => 'Email sudah terdaftar. Masuk dulu, lalu kembali ke halaman ini.'], [
            'form.phone' => 'telepon', 'form.institution' => 'asal kampus', 'form.gpa' => 'IPK', 'form.cover_letter' => 'surat lamaran', 'cv' => 'CV (PDF)',
            'account.name' => 'nama', 'account.email' => 'email', 'account.password' => 'kata sandi',
        ]);

        $user = auth()->user();
        if (! $user) {
            $user = User::create(['name' => trim($this->account['name']), 'email' => mb_strtolower(trim($this->account['email'])), 'password' => $this->account['password'], 'is_active' => true]);
            $user->assignRole('pelamar');
        }
        $app = $this->attempt(fn () => $service->apply($this->opening, $user, $this->form, $this->cv));
        if ($app) {
            if (! auth()->check()) {
                Auth::login($user);
                session()->regenerate();
            }
            session()->flash('status', 'Lamaran '.$app->number.' terkirim. Pantau statusnya di halaman ini.');

            return $this->redirectRoute('me.applications');
        }
    }

    public function render()
    {
        return view('livewire.public.apply', ['o' => $this->opening, 'already' => auth()->check() && $this->opening->applications()->where('user_id', auth()->id())->exists()])
            ->layout('components.layouts.public', ['title' => 'Lamar: '.$this->opening->title]);
    }
}
