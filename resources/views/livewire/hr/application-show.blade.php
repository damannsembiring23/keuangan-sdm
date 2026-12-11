@use('App\Models\JobApplication')
@use('App\Models\Employee')
<div>
    <x-page-header :title="$a->user->name" :subtitle="$a->opening->title.' · '.$a->number">
        <x-slot:actions><span class="badge {{ $a->stageColor() }} self-center">{{ $a->stageLabel() }}</span><a href="{{ route('hr.applications', ['lowongan' => $a->job_opening_id]) }}" wire:navigate class="btn-secondary">Kembali</a></x-slot:actions>
    </x-page-header>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card card-body">
                <dl class="grid gap-4 text-sm sm:grid-cols-3">
                    <div><dt class="text-slate-500">Email</dt><dd>{{ $a->user->email }}</dd></div>
                    <div><dt class="text-slate-500">Telepon</dt><dd>{{ $a->phone }}</dd></div>
                    <div><dt class="text-slate-500">Pendidikan</dt><dd>{{ $a->education }} · {{ $a->institution }}</dd></div>
                    <div><dt class="text-slate-500">IPK</dt><dd>{{ $a->gpa ? number_format($a->gpa, 2, ',', '') : '—' }}</dd></div>
                    <div><dt class="text-slate-500">Pengalaman</dt><dd>{{ $a->experience_years }} tahun</dd></div>
                    <div><dt class="text-slate-500">CV</dt><dd><a href="{{ route('hr.cv', $a) }}" target="_blank" class="text-indigo-700 hover:underline">{{ $a->cv_name }}</a></dd></div>
                </dl>
                <h3 class="mt-5 text-sm font-medium text-slate-500">Surat lamaran</h3>
                <p class="mt-1 whitespace-pre-line text-sm leading-relaxed">{{ $a->cover_letter }}</p>
            </section>

            @if ($next && $next !== 'hired')
                <section class="card card-body space-y-3">
                    <h3 class="font-semibold">Tindakan</h3>
                    @if (in_array($a->stage, ['test', 'interview']))
                        <div><label class="label" for="sc">Nilai {{ $a->stage === 'test' ? 'tes tertulis' : 'wawancara' }} (0–100)</label><input id="sc" type="number" step="0.5" min="0" max="100" wire:model="score" class="input w-32"></div>
                    @endif
                    <div><label class="label" for="nt">Catatan</label><textarea id="nt" wire:model="note" rows="2" class="input" placeholder="Mis. jadwal tes Kamis 10.00 di Gedung B; wajib diisi bila tidak lolos"></textarea></div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" wire:click="advance" class="btn-primary">Lanjut ke {{ JobApplication::STAGES[$next] }}</button>
                        <button type="button" wire:click="reject" wire:confirm="Nyatakan tidak lolos?" class="btn-secondary text-rose-700">Tidak lolos</button>
                    </div>
                </section>
            @elseif ($a->stage === 'offered')
                <form wire:submit="hireNow" class="card card-body grid gap-4 sm:grid-cols-2">
                    <h3 class="font-semibold sm:col-span-2">Terima sebagai pegawai</h3>
                    <div><label class="label" for="hn">NIP</label><input id="hn" wire:model="hire.nip" class="input">@error('hire.nip')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="hp">Jabatan</label><input id="hp" wire:model="hire.position" class="input">@error('hire.position')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="hs">Gaji pokok</label><input id="hs" type="number" wire:model="hire.base_salary" class="input">@error('hire.base_salary')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="hj">Mulai bekerja</label><input id="hj" type="date" wire:model="hire.join_date" class="input"></div>
                    <div><label class="label" for="ht">Status PTKP</label><select id="ht" wire:model="hire.ptkp" class="input">@foreach (array_keys(Employee::PTKP) as $p)<option>{{ $p }}</option>@endforeach</select></div>
                    <div class="flex items-end justify-end gap-2"><button type="button" wire:click="reject" class="btn-secondary">Penawaran ditolak</button><button type="submit" class="btn-primary">Terima & buat data pegawai</button></div>
                </form>
            @endif
        </div>
        <aside class="card">
            <div class="border-b border-slate-200 px-5 py-3 font-semibold">Riwayat</div>
            <ol class="divide-y divide-slate-100 text-sm">
                @foreach ($a->logs as $log)
                    <li class="px-5 py-3"><div class="font-medium">{{ JobApplication::STAGES[$log->stage] ?? $log->stage }}</div><div class="text-xs text-slate-500">{{ $log->created_at->format('d/m/Y H:i') }} · {{ $log->user?->name }}</div>@if ($log->note)<p class="mt-1 text-slate-600">{{ $log->note }}</p>@endif</li>
                @endforeach
            </ol>
        </aside>
    </div>
</div>
