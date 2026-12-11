@use('App\Models\JobApplication')
<div class="mx-auto max-w-3xl px-5 py-12">
    <a href="{{ route('public.job', $o->slug) }}" class="text-sm text-[#3730a3] underline">← {{ $o->title }}</a>
    <h1 class="mt-3 font-display text-3xl font-semibold text-[#1c2554] sm:text-4xl">Lamar: {{ $o->title }}</h1>
    <p class="mt-2 text-[#4b5563]">{{ $o->unit }} · ditutup {{ $o->closes_on->translatedFormat('j F Y') }}</p>

    @if (! $o->isOpen())
        <p class="mt-8 rounded-2xl border-2 border-[#9ca3af] p-6 text-lg">Lowongan ini sudah ditutup.</p>
    @elseif ($already)
        <p class="mt-8 rounded-2xl border-2 border-emerald-600 p-6">Anda sudah melamar posisi ini. <a href="{{ route('me.applications') }}" class="font-semibold text-[#3730a3] underline">Lihat status lamaran</a>.</p>
    @else
        <form wire:submit="submit" class="mt-8 space-y-8">
            @guest
                <fieldset class="space-y-4 rounded-2xl border border-[#d9dcf2] p-6">
                    <legend class="px-2 font-display text-lg font-semibold text-[#1c2554]">Akun pelamar</legend>
                    <p class="text-sm text-[#6b7280]">Dipakai untuk memantau tahap seleksi. Sudah punya akun? <a href="{{ route('login') }}" class="text-[#3730a3] underline">Masuk</a>.</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2"><label class="label" for="an">Nama lengkap (dengan gelar)</label><input id="an" wire:model="account.name" class="input" autocomplete="name">@error('account.name')<p class="error">{{ $message }}</p>@enderror</div>
                        <div><label class="label" for="ae">Email</label><input id="ae" type="email" wire:model="account.email" class="input" autocomplete="email">@error('account.email')<p class="error">{{ $message }}</p>@enderror</div>
                        <div><label class="label" for="ap">Kata sandi</label><input id="ap" type="password" wire:model="account.password" class="input" autocomplete="new-password">@error('account.password')<p class="error">{{ $message }}</p>@enderror</div>
                    </div>
                </fieldset>
            @endguest
            <fieldset class="grid gap-4 rounded-2xl border border-[#d9dcf2] p-6 sm:grid-cols-2">
                <legend class="px-2 font-display text-lg font-semibold text-[#1c2554]">Data lamaran</legend>
                <div><label class="label" for="fp">Telepon / WhatsApp</label><input id="fp" wire:model="form.phone" class="input" autocomplete="tel">@error('form.phone')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="fe">Pendidikan terakhir</label><select id="fe" wire:model="form.education" class="input">@foreach (JobApplication::EDUCATION as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
                <div><label class="label" for="fi">Asal perguruan tinggi</label><input id="fi" wire:model="form.institution" class="input">@error('form.institution')<p class="error">{{ $message }}</p>@enderror</div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label" for="fg">IPK</label><input id="fg" type="number" step="0.01" min="0" max="4" wire:model="form.gpa" class="input">@error('form.gpa')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="fx">Pengalaman (th)</label><input id="fx" type="number" min="0" wire:model="form.experience_years" class="input"></div>
                </div>
                <div class="sm:col-span-2"><label class="label" for="fc">Surat lamaran singkat</label><textarea id="fc" wire:model="form.cover_letter" rows="6" class="input" placeholder="Mengapa Anda cocok untuk posisi ini (minimal 100 karakter)."></textarea>@error('form.cover_letter')<p class="error">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label class="label" for="fv">CV dan ijazah dalam satu PDF (maks. 5 MB)</label><input id="fv" type="file" wire:model="cv" accept="application/pdf" class="block w-full text-sm">@error('cv')<p class="error">{{ $message }}</p>@enderror</div>
            </fieldset>
            <button type="submit" class="rounded-full bg-[#1c2554] px-8 py-3 font-semibold text-white hover:bg-[#3730a3]">Kirim lamaran</button>
        </form>
    @endif
</div>
