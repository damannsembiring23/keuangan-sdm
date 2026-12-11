@use('App\Models\JobApplication')
<div>
    <x-page-header title="Lamaran saya" subtitle="Pantau tahap seleksi setiap lamaran.">
        <x-slot:actions><a href="{{ route('public.jobs') }}" class="btn-secondary">Lowongan lain</a></x-slot:actions>
    </x-page-header>
    <div class="space-y-4">
        @forelse ($apps as $a)
            @php
                $order = array_keys(array_diff_key(JobApplication::STAGES, ['rejected' => 1]));
                $pos = array_search($a->stage === 'rejected' ? ($a->logs->skip(1)->first()?->stage ?? 'applied') : $a->stage, $order, true);
            @endphp
            <section class="card card-body">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div><h2 class="font-semibold">{{ $a->opening->title }}</h2><div class="text-sm text-slate-500">{{ $a->opening->unit }} · {{ $a->number }} · dikirim {{ $a->created_at->translatedFormat('j F Y') }}</div></div>
                    <span class="badge {{ $a->stageColor() }}">{{ $a->stageLabel() }}</span>
                </div>
                <ol class="mt-5 grid grid-cols-3 gap-2 text-xs sm:grid-cols-6">
                    @foreach ($order as $i => $st)
                        <li class="border-t-4 pt-2 {{ $a->stage === 'rejected' ? ($i <= $pos ? 'border-slate-400 text-slate-600' : 'border-slate-200 text-slate-400') : ($i <= $pos ? 'border-emerald-600 text-slate-800' : 'border-slate-200 text-slate-400') }}">{{ JobApplication::STAGES[$st] }}</li>
                    @endforeach
                </ol>
                <p class="mt-4 text-sm text-slate-600">
                    @switch($a->stage)
                        @case('applied') Lamaran Anda sudah kami terima dan menunggu seleksi berkas. @break
                        @case('screening') Berkas Anda sedang diseleksi. @break
                        @case('test') Anda lolos seleksi berkas. Jadwal tes tertulis dikirim ke email Anda. @break
                        @case('interview') Anda lolos tes tertulis. Jadwal wawancara dikirim ke email Anda. @break
                        @case('offered') Selamat, Anda mendapat penawaran kerja. Tim SDM akan menghubungi Anda. @break
                        @case('hired') Selamat bergabung! Akun Anda kini juga bisa melihat slip gaji. @break
                        @case('rejected') Terima kasih atas minat Anda. Lamaran ini belum dapat kami lanjutkan. @break
                    @endswitch
                </p>
            </section>
        @empty
            <div class="card card-body text-center text-sm text-slate-500">Belum ada lamaran.</div>
        @endforelse
    </div>
</div>
