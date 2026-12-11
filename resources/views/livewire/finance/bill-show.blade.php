@use('App\Support\Format')
<div>
    <x-page-header :title="$b->student->name" :subtitle="$b->student->nim.' · '.$b->student->studyProgram->full_name.' · UKT '.$b->term.' · '.$b->number">
        <x-slot:actions><a href="{{ route('finance.bills') }}" wire:navigate class="btn-secondary">Kembali</a></x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($b->installment_status === 'requested')
                <section class="card card-body border-indigo-300 bg-indigo-50/40">
                    <h2 class="font-semibold">Pengajuan cicilan {{ $b->installment_count }}×</h2>
                    <p class="mt-1 text-sm text-slate-700">“{{ $b->installment_reason }}”</p>
                    <p class="mt-1 text-sm text-slate-500">Bila disetujui: {{ $b->installment_count }} angsuran ± {{ Format::rupiah(intdiv($b->netAmount(), $b->installment_count)) }}, jatuh tempo bulanan mulai {{ $b->due_on->translatedFormat('j F Y') }}.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <input wire:model="note" class="input min-w-0 flex-1" placeholder="Catatan (wajib bila ditolak)" aria-label="Catatan">
                        <button type="button" wire:click="decide(true)" class="btn-primary">Setujui</button>
                        <button type="button" wire:click="decide(false)" class="btn-secondary">Tolak</button>
                    </div>
                </section>
            @endif

            <section class="card overflow-x-auto">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3"><span class="font-semibold">Angsuran</span><span class="badge {{ $b->statusColor() }}">{{ $b->statusLabel() }}</span></div>
                <table class="table-base">
                    <thead><tr><th>#</th><th>Jatuh tempo</th><th class="text-right">Pokok</th><th class="text-right">Denda</th><th class="text-right">Dibayar</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($b->installments as $i)
                            <tr>
                                <td>{{ $i->seq }}</td>
                                <td class="{{ $i->isOverdue() ? 'font-semibold text-rose-600' : '' }}">{{ $i->due_on->format('d/m/Y') }}</td>
                                <td class="text-right tabular-nums">{{ Format::rupiah($i->amount) }}</td>
                                <td class="text-right tabular-nums">{{ $i->fine ? Format::rupiah($i->fine) : '—' }}@if ($i->fine && ! $i->paid_at && auth()->user()->can('finance.approve'))<button type="button" wire:click="waive({{ $i->id }})" wire:confirm="Hapus denda angsuran ini?" class="ml-2 text-xs text-indigo-700 hover:underline">hapus</button>@endif</td>
                                <td class="text-right tabular-nums">{{ $i->paid_amount ? Format::rupiah($i->paid_amount) : '—' }}</td>
                                <td class="text-right">
                                    @if ($i->amountDue() > 0 && $b->status !== 'void')
                                        <button type="button" wire:click="pay({{ $i->id }})" wire:confirm="Catat pembayaran {{ Format::rupiah($i->amountDue()) }} ({{ $method === 'cash' ? 'tunai' : 'transfer' }})?" @disabled(! $i->isPayable()) class="btn-primary btn-sm">Terima {{ Format::rupiah($i->amountDue()) }}</button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($b->outstanding() > 0 && $b->status !== 'void')
                    <div class="flex flex-wrap items-center gap-3 border-t border-slate-200 px-5 py-3 text-sm">
                        <span class="text-slate-500">Pembayaran di loket:</span>
                        <label class="flex items-center gap-1"><input type="radio" wire:model.live="method" value="cash"> Tunai</label>
                        <label class="flex items-center gap-1"><input type="radio" wire:model.live="method" value="transfer"> Transfer</label>
                        @if ($method === 'transfer')<input wire:model="reference" class="input w-56 py-1" placeholder="No. referensi transfer" aria-label="Referensi">@endif
                    </div>
                @endif
            </section>

            <section class="card overflow-x-auto">
                <div class="border-b border-slate-200 px-5 py-3 font-semibold">Riwayat pembayaran</div>
                <table class="table-base">
                    <thead><tr><th>Nomor</th><th>Tanggal</th><th>Metode</th><th class="text-right">Jumlah</th><th>Petugas</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($b->payments as $p)
                            <tr><td class="font-mono text-xs">{{ $p->number }}</td><td>{{ $p->paid_at->format('d/m/Y H:i') }}</td><td>{{ $p->method->label() }}@if ($p->reference)<div class="text-xs text-slate-500">{{ $p->reference }}</div>@endif</td><td class="text-right tabular-nums">{{ Format::rupiah($p->amount) }}</td><td class="text-sm">{{ $p->receiver?->name ?? 'Mandiri (QRIS)' }}</td><td class="text-right"><a href="{{ route('receipts.show', $p) }}" target="_blank" class="text-sm text-indigo-700 hover:underline">Cetak</a></td></tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-500">Belum ada pembayaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
        <aside class="space-y-6">
            <section class="card card-body text-sm">
                <dl class="space-y-2">
                    <div class="flex justify-between"><dt class="text-slate-500">UKT kelompok {{ $b->student->ukt_group }}</dt><dd class="tabular-nums">{{ Format::rupiah($b->base_amount) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Beasiswa{{ $b->scholarship ? ' '.$b->scholarship->name : '' }}</dt><dd class="tabular-nums">− {{ Format::rupiah($b->discount) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Denda</dt><dd class="tabular-nums">{{ Format::rupiah($b->totalFine()) }}</dd></div>
                    <div class="flex justify-between border-t border-slate-200 pt-2"><dt class="text-slate-500">Dibayar</dt><dd class="tabular-nums">{{ Format::rupiah($b->paid_amount) }}</dd></div>
                    <div class="flex justify-between text-base font-semibold"><dt>Sisa</dt><dd class="tabular-nums">{{ Format::rupiah($b->outstanding()) }}</dd></div>
                </dl>
                @if ($b->installment_note)<p class="mt-3 rounded-lg bg-slate-50 p-2 text-slate-600">{{ $b->installment_note }}</p>@endif
            </section>
            @can('finance.approve')
                @if ($b->paid_amount == 0 && $b->status !== 'void')
                    <section class="card card-body space-y-2 text-sm">
                        <h3 class="font-semibold">Batalkan tagihan</h3>
                        <p class="text-slate-600">Mis. mahasiswa mengundurkan diri sebelum membayar.</p>
                        <input wire:model="note" class="input" placeholder="Alasan pembatalan" aria-label="Alasan pembatalan">
                        <button type="button" wire:click="void" wire:confirm="Batalkan tagihan ini?" class="btn-secondary w-full justify-center text-rose-700">Batalkan</button>
                    </section>
                @endif
            @endcan
        </aside>
    </div>
</div>
