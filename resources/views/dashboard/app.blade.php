@use('App\Support\Format')
@isset($app['bills'])
    <div class="card card-body">
        @php $due = $app['bills']->sum(fn ($b) => $b->outstanding()); $next = $app['bills']->flatMap->installments->filter(fn ($i) => $i->amountDue() > 0)->sortBy('due_on')->first(); @endphp
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-sm text-slate-500">Sisa tagihan UKT</div>
                <div class="text-2xl font-semibold tabular-nums">{{ Format::rupiah($due) }}</div>
                @if ($next)<div class="text-sm {{ $next->isOverdue() ? 'font-semibold text-rose-600' : 'text-slate-600' }}">Jatuh tempo berikutnya {{ $next->due_on->translatedFormat('j F Y') }} · {{ Format::rupiah($next->amountDue()) }}</div>@else<div class="text-sm text-emerald-700">Semua tagihan lunas.</div>@endif
            </div>
            <a href="{{ route('me.bills') }}" wire:navigate class="btn-primary">{{ $due ? 'Bayar dengan QRIS' : 'Lihat tagihan' }}</a>
        </div>
    </div>
@endisset
@isset($app['last_slip'])
    <div class="card card-body flex flex-wrap items-center justify-between gap-4">
        <div><div class="text-sm text-slate-500">Gaji {{ $app['last_slip']->run->label() }}</div><div class="text-2xl font-semibold tabular-nums">{{ Format::rupiah($app['last_slip']->net) }}</div></div>
        <div class="flex gap-2"><a href="{{ route('payslips.pdf', $app['last_slip']) }}" target="_blank" class="btn-secondary">Slip PDF</a><a href="{{ route('me.payslips') }}" wire:navigate class="btn-primary">Semua slip</a></div>
    </div>
@endisset
@isset($app['applications'])
    <div class="card">
        <div class="flex items-baseline justify-between border-b border-slate-200 px-5 py-3"><span class="font-semibold">Lamaran saya</span><a href="{{ route('public.jobs') }}" class="text-sm text-indigo-700 hover:underline">Lowongan</a></div>
        <ul class="divide-y divide-slate-100">
            @forelse ($app['applications'] as $a)
                <li><a href="{{ route('me.applications') }}" wire:navigate class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50"><span>{{ $a->opening->title }}</span><span class="badge {{ $a->stageColor() }}">{{ $a->stageLabel() }}</span></a></li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-slate-500">Belum ada lamaran.</li>
            @endforelse
        </ul>
    </div>
@endisset
@isset($app['finance'])
    @push('dashboard-stats')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat icon="building" label="Saldo kas & bank" :value="Format::rupiah($app['finance']['balance'])" />
        <x-stat icon="plus" label="Masuk bulan ini" :value="Format::rupiah($app['finance']['in'])" />
        <x-stat icon="cash" label="Keluar bulan ini" :value="Format::rupiah($app['finance']['out'])" />
        <x-stat icon="clock" label="Piutang UKT" :value="Format::rupiah($app['finance']['receivable'])" />
    </div>
    @endpush
    <div class="card">
        <div class="flex items-baseline justify-between border-b border-slate-200 px-5 py-3"><span class="font-semibold">Transaksi terakhir</span><a href="{{ route('finance.cash') }}" wire:navigate class="text-sm text-indigo-700 hover:underline">Buku kas</a></div>
        <ul class="divide-y divide-slate-100 text-sm">
            @foreach ($app['recent'] as $t)
                <li class="flex items-center justify-between gap-3 px-5 py-2.5"><span class="min-w-0 truncate">{{ $t->description }} <span class="text-slate-500">· {{ $t->category->name }}</span></span><span class="shrink-0 tabular-nums {{ $t->direction === 'in' ? 'text-emerald-700' : 'text-rose-700' }}">{{ $t->direction === 'in' ? '+' : '−' }}{{ Format::rupiah($t->amount, false) }}</span></li>
            @endforeach
        </ul>
    </div>
@endisset
@isset($app['runs'])
    @if ($app['runs']->isNotEmpty())
        <div class="card">
            <div class="border-b border-slate-200 px-5 py-3 font-semibold">Penggajian berjalan</div>
            <ul class="divide-y divide-slate-100">
                @foreach ($app['runs'] as $r)
                    <li><a href="{{ route('hr.payroll.show', $r) }}" wire:navigate class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50"><span class="font-medium">{{ $r->label() }}</span><span class="flex items-center gap-3"><span class="tabular-nums">{{ Format::rupiah($r->total_net) }}</span><span class="badge {{ $r->statusColor() }}">{{ $r->statusLabel() }}</span></span></a></li>
                @endforeach
            </ul>
        </div>
    @endif
@endisset
