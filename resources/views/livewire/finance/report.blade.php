@use('App\Support\Format')
@php $totalIn = $in->sum(); $totalOut = $out->sum(); $max = max(1, collect($months)->max(fn ($m) => max($m['in'], $m['out']))); @endphp
<div>
    <x-page-header title="Laporan keuangan" :subtitle="'Arus kas '.$start->translatedFormat('F Y').' – '.$end->translatedFormat('F Y')">
        <x-slot:actions>
            <input type="month" wire:model.live="from" class="input w-auto" aria-label="Dari bulan">
            <input type="month" wire:model.live="to" class="input w-auto" aria-label="Sampai bulan">
            <a href="{{ route('finance.report.pdf', ['from' => $from, 'to' => $to]) }}" target="_blank" class="btn-secondary">PDF</a>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat icon="building" label="Saldo awal" :value="Format::rupiah($opening)" />
        <x-stat icon="plus" label="Penerimaan" :value="Format::rupiah($totalIn)" />
        <x-stat icon="cash" label="Pengeluaran" :value="Format::rupiah($totalOut)" />
        <x-stat icon="chart" label="Saldo akhir" :value="Format::rupiah($opening + $totalIn - $totalOut)" />
    </div>

    <section class="card card-body mb-6">
        <div class="flex items-center justify-between"><h2 class="font-semibold">Per bulan</h2><div class="flex gap-4 text-xs"><span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-600"></span>Masuk</span><span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-rose-500"></span>Keluar</span></div></div>
        <div class="mt-6 flex h-48 items-end gap-3" role="img" aria-label="Grafik penerimaan dan pengeluaran per bulan">
            @foreach ($months as $m)
                <div class="flex h-full flex-1 flex-col justify-end">
                    <div class="flex flex-1 items-end justify-center gap-1">
                        <div class="w-1/2 max-w-6 rounded-t bg-emerald-600" style="height: {{ max(1, round($m['in'] / $max * 100)) }}%" title="Masuk {{ Format::rupiah($m['in']) }}"></div>
                        <div class="w-1/2 max-w-6 rounded-t bg-rose-500" style="height: {{ max(1, round($m['out'] / $max * 100)) }}%" title="Keluar {{ Format::rupiah($m['out']) }}"></div>
                    </div>
                    <div class="mt-1 text-center text-[11px] text-slate-500">{{ $m['label'] }}</div>
                </div>
            @endforeach
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-3">
        @foreach ([['Penerimaan', $in, $totalIn, 'text-emerald-700'], ['Pengeluaran', $out, $totalOut, 'text-rose-700']] as [$title, $set, $total, $color])
            <section class="card">
                <div class="border-b border-slate-200 px-5 py-3 font-semibold">{{ $title }} per kategori</div>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($set as $name => $amount)
                        <li class="flex justify-between px-5 py-2.5"><span>{{ $name }}</span><span class="tabular-nums">{{ Format::rupiah($amount) }}</span></li>
                    @empty
                        <li class="px-5 py-4 text-slate-500">Tidak ada.</li>
                    @endforelse
                    <li class="flex justify-between px-5 py-2.5 font-semibold"><span>Total</span><span class="tabular-nums {{ $color }}">{{ Format::rupiah($total) }}</span></li>
                </ul>
            </section>
        @endforeach
        <section class="card">
            <div class="border-b border-slate-200 px-5 py-3 font-semibold">Piutang UKT (saat ini)</div>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($receivable as $term => $r)
                    <li class="flex justify-between px-5 py-2.5"><span>{{ $term }} <span class="text-slate-500">({{ $r['count'] }} tagihan)</span></span><span class="tabular-nums">{{ Format::rupiah($r['amount']) }}</span></li>
                @empty
                    <li class="px-5 py-4 text-slate-500">Tidak ada piutang.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
