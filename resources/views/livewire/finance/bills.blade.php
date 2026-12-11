@use('App\Support\Format')
@use('App\Models\TuitionBill')
<div>
    <x-page-header title="Tagihan UKT" subtitle="Pantau pembayaran, proses pengajuan cicilan, dan kenakan denda keterlambatan.">
        <x-slot:actions>
            <button type="button" wire:click="applyFines" wire:confirm="Kenakan denda {{ Format::rupiah(config('kampus.late_fee')) }} untuk setiap angsuran yang lewat jatuh tempo dan belum didenda?" class="btn-secondary">Hitung denda</button>
            <a href="{{ route('finance.bills.export', array_filter(['term' => $term, 'status' => $status, 'prodi' => $prodi])) }}" class="btn-secondary">Ekspor Excel</a>
        </x-slot:actions>
    </x-page-header>

    @php $pct = $summary['billed'] ? round($summary['paid'] / $summary['billed'] * 100) : 0; @endphp
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat icon="cash" label="Total tagihan bersih" :value="Format::rupiah($summary['billed'])" />
        <x-stat icon="check" label="Sudah diterima" :value="Format::rupiah($summary['paid'])" />
        <x-stat icon="chart" label="Tingkat pelunasan" :value="$pct.'%'" />
        <button type="button" wire:click="$toggle('requests')" class="text-left"><x-stat icon="inbox" label="Pengajuan cicilan menunggu" :value="$summary['requests']" /></button>
    </div>

    <div class="card">
        <div class="flex flex-wrap gap-3 border-b border-slate-200 p-4">
            <input wire:model.live.debounce.300ms="search" class="input max-w-xs" placeholder="NIM, nama, atau nomor tagihan" aria-label="Cari">
            <select wire:model.live="term" class="input w-auto" aria-label="Semester"><option value="">Semua semester</option>@foreach ($terms as $t)<option>{{ $t }}</option>@endforeach</select>
            <select wire:model.live="status" class="input w-auto" aria-label="Status"><option value="">Semua status</option>@foreach (TuitionBill::STATUSES as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach<option value="overdue">Lewat jatuh tempo</option></select>
            <select wire:model.live="prodi" class="input w-auto" aria-label="Prodi"><option value="">Semua prodi</option>@foreach ($programs as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select>
            @if ($requests)<button type="button" wire:click="$set('requests', false)" class="badge bg-indigo-100 text-indigo-800">Hanya pengajuan cicilan ×</button>@endif
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Mahasiswa</th><th>Semester</th><th class="text-right">Tagihan</th><th class="text-right">Dibayar</th><th>Jatuh tempo</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($rows as $b)
                        @php $next = $b->installments->first(fn ($i) => $i->amountDue() > 0); @endphp
                        <tr wire:key="b-{{ $b->id }}">
                            <td><a href="{{ route('finance.bill', $b) }}" wire:navigate class="font-medium hover:text-indigo-700">{{ $b->student->name }}</a><div class="font-mono text-xs text-slate-500">{{ $b->student->nim }} · {{ $b->student->studyProgram->name }}</div></td>
                            <td class="text-sm">{{ $b->term }}</td>
                            <td class="text-right tabular-nums">{{ Format::rupiah($b->netAmount() + $b->installments->sum('fine')) }}@if ($b->discount)<div class="text-xs text-emerald-700">beasiswa − {{ Format::rupiah($b->discount) }}</div>@endif</td>
                            <td class="text-right tabular-nums">{{ Format::rupiah($b->paid_amount) }}</td>
                            <td class="text-sm {{ $next?->isOverdue() ? 'font-semibold text-rose-600' : '' }}">{{ $next?->due_on->format('d/m/Y') ?? '—' }}@if ($b->installments->count() > 1)<div class="text-xs text-slate-500">{{ $b->installments->count() }}× cicilan</div>@endif</td>
                            <td><span class="badge {{ $b->statusColor() }}">{{ $b->statusLabel() }}</span>@if ($b->installment_status === 'requested') <span class="badge bg-indigo-100 text-indigo-800">ajukan cicilan</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-500">Tidak ada tagihan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4">{{ $rows->links() }}</div>
    </div>
</div>
