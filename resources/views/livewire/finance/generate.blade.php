@use('App\Support\Format')
<div>
    <x-page-header title="Terbitkan tagihan semester" subtitle="Tagihan dibuat untuk mahasiswa aktif (sesuai kelompok UKT) dan cuti (biaya cuti). Beasiswa semester tersebut langsung dipotongkan." />
    <div class="grid gap-6 lg:grid-cols-3">
        <form wire:submit="generate" class="card card-body space-y-4">
            <div><label class="label" for="tm">Semester</label><input id="tm" wire:model.live.debounce.500ms="term" class="input" placeholder="2026/2027 Genap">@error('term')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="du">Batas bayar</label><input id="du" type="date" wire:model="dueOn" class="input">@error('dueOn')<p class="error">{{ $message }}</p>@enderror</div>
            <button type="submit" wire:confirm="Terbitkan {{ $pending }} tagihan {{ $term }}?" class="btn-primary w-full justify-center" @disabled(! $pending)>Terbitkan {{ $pending }} tagihan</button>
        </form>
        <div class="card card-body lg:col-span-2">
            <h2 class="font-semibold">Pratinjau {{ $term }}</h2>
            <dl class="mt-4 grid gap-4 sm:grid-cols-3">
                <div><dt class="text-sm text-slate-500">Belum punya tagihan</dt><dd class="text-2xl font-semibold tabular-nums">{{ $pending }}</dd><dd class="text-xs text-slate-500">{{ $leave }} di antaranya cuti</dd></div>
                <div><dt class="text-sm text-slate-500">Nilai bruto</dt><dd class="text-2xl font-semibold tabular-nums">{{ Format::rupiah($gross) }}</dd></div>
                <div><dt class="text-sm text-slate-500">Potongan beasiswa</dt><dd class="text-2xl font-semibold tabular-nums">{{ Format::rupiah($disc) }}</dd><dd class="text-xs text-slate-500">{{ $awards }} penerima</dd></div>
            </dl>
            <table class="table-base mt-6">
                <thead><tr><th>Kelompok UKT</th><th class="text-right">Tarif per semester</th><th class="text-right">Mahasiswa</th></tr></thead>
                <tbody>
                    @foreach (config('kampus.ukt_rates') as $g => $rate)
                        <tr><td>Kelompok {{ $g }}</td><td class="text-right tabular-nums">{{ Format::rupiah($rate) }}</td><td class="text-right tabular-nums">{{ $byGroup[$g] ?? 0 }}</td></tr>
                    @endforeach
                    <tr><td>Cuti akademik</td><td class="text-right tabular-nums">{{ Format::rupiah(config('kampus.leave_fee')) }}</td><td class="text-right tabular-nums">{{ $leave }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
