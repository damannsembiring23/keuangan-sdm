@use('App\Support\Format')
<div>
    <x-page-header title="Tagihan UKT" :subtitle="$student->nim.' · '.$student->studyProgram->full_name.' · kelompok UKT '.$student->ukt_group" />

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @forelse ($bills as $bill)
                <section class="card" wire:key="b-{{ $bill->id }}">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 px-5 py-4">
                        <div>
                            <div class="flex items-center gap-2"><h2 class="font-semibold">UKT {{ $bill->term }}</h2><span class="badge {{ $bill->statusColor() }}">{{ $bill->statusLabel() }}</span></div>
                            <div class="font-mono text-xs text-slate-500">{{ $bill->number }}</div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm text-slate-500">Sisa tagihan</div>
                            <div class="text-xl font-semibold tabular-nums">{{ Format::rupiah($bill->outstanding()) }}</div>
                        </div>
                    </div>
                    <dl class="grid gap-3 px-5 py-4 text-sm sm:grid-cols-3">
                        <div><dt class="text-slate-500">UKT</dt><dd class="tabular-nums">{{ Format::rupiah($bill->base_amount) }}</dd></div>
                        <div><dt class="text-slate-500">Beasiswa</dt><dd class="tabular-nums">{{ $bill->discount ? '− '.Format::rupiah($bill->discount).' ('.$bill->scholarship?->name.')' : '—' }}</dd></div>
                        <div><dt class="text-slate-500">Denda</dt><dd class="tabular-nums {{ $bill->totalFine() ? 'text-rose-600' : '' }}">{{ $bill->totalFine() ? Format::rupiah($bill->totalFine()) : '—' }}</dd></div>
                    </dl>
                    @if ($bill->status !== 'void')
                        <table class="table-base border-t border-slate-200">
                            <thead><tr><th>Angsuran</th><th>Jatuh tempo</th><th class="text-right">Jumlah</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($bill->installments as $inst)
                                    <tr>
                                        <td>{{ $bill->installments->count() > 1 ? 'Ke-'.$inst->seq : 'Lunas sekaligus' }}</td>
                                        <td class="{{ $inst->isOverdue() ? 'font-semibold text-rose-600' : '' }}">{{ $inst->due_on->translatedFormat('j M Y') }}</td>
                                        <td class="text-right tabular-nums">{{ Format::rupiah($inst->amount) }}@if ($inst->fine)<div class="text-xs text-rose-600">+ denda {{ Format::rupiah($inst->fine) }}</div>@endif</td>
                                        <td>
                                            @if ($inst->amountDue() === 0)
                                                <span class="badge bg-emerald-100 text-emerald-800">Lunas {{ $inst->paid_at?->format('d/m/Y') }}</span>
                                            @elseif ($inst->isOverdue())
                                                <span class="badge bg-rose-100 text-rose-700">Terlambat</span>
                                            @else
                                                <span class="badge bg-amber-100 text-amber-800">Belum dibayar</span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            @if ($inst->amountDue() > 0)
                                                <button type="button" wire:click="pay({{ $inst->id }})" @disabled(! $inst->isPayable()) class="btn-primary btn-sm">Bayar</button>
                                            @else
                                                @php $p = $bill->payments->firstWhere('bill_installment_id', $inst->id); @endphp
                                                @if ($p)<a href="{{ route('receipts.show', $p) }}" target="_blank" class="text-sm text-indigo-700 hover:underline">Bukti bayar</a>@endif
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-5 py-3 text-sm">
                        <span class="text-slate-600">
                            @if ($bill->installment_status !== 'none'){{ \App\Models\TuitionBill::INSTALLMENT[$bill->installment_status] }}@if ($bill->installment_note): {{ $bill->installment_note }}@endif @endif
                        </span>
                        @if ($bill->status === 'unpaid' && $bill->paid_amount == 0 && in_array($bill->installment_status, ['none', 'rejected']) && $bill->due_on->gte(now()->startOfDay()))
                            <button type="button" wire:click="$set('requestBillId', {{ $bill->id }})" class="text-indigo-700 hover:underline">Ajukan cicilan</button>
                        @endif
                    </div>
                </section>
            @empty
                <div class="card card-body text-center text-sm text-slate-500">Belum ada tagihan.</div>
            @endforelse
        </div>

        <aside class="space-y-6">
            @if ($paying)
                <section class="card">
                    <div class="border-b border-slate-200 px-5 py-3">
                        <div class="font-semibold">Bayar {{ $paying->bill->installments()->count() > 1 ? 'angsuran ke-'.$paying->seq : 'UKT' }} {{ $paying->bill->term }}</div>
                        <div class="mt-2 flex gap-2 text-sm">
                            @foreach (['qris' => 'QRIS', 'transfer' => 'Transfer bank'] as $m => $l)
                                <button type="button" wire:click="$set('method', '{{ $m }}')" class="rounded-full px-3 py-1 {{ $method === $m ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $l }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="card-body space-y-4">
                        @if ($method === 'qris')
                            @include('livewire.partials.qris-panel', ['outstanding' => $paying->amountDue()])
                        @else
                            @include('livewire.partials.bank-card', ['amount' => $paying->amountDue()])
                            <p class="text-sm text-slate-600">Tulis <strong class="font-mono">{{ $paying->paymentReference() }}</strong> di berita transfer, lalu kirim bukti transfer ke bagian keuangan. Pembayaran dicatat petugas paling lambat 1 hari kerja.</p>
                        @endif
                        <button type="button" wire:click="$set('payingId', null)" class="w-full text-sm text-slate-500 hover:text-slate-700">Tutup</button>
                    </div>
                </section>
            @endif
            <section class="card card-body text-sm text-slate-600">
                <h3 class="font-semibold text-slate-900">Ketentuan</h3>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li>Angsuran dibayar berurutan dan penuh.</li>
                    <li>Keterlambatan dikenai denda {{ Format::rupiah(config('kampus.late_fee')) }} per angsuran.</li>
                    <li>Cicilan paling banyak {{ config('kampus.max_installments') }} kali, diajukan sebelum batas bayar.</li>
                </ul>
            </section>
        </aside>
    </div>

    <x-modal :show="(bool) $requestBillId" title="Ajukan cicilan UKT" close="$set('requestBillId', null)">
        <form wire:submit="requestInstallment" class="space-y-4">
            <div><label class="label" for="cn">Jumlah angsuran</label><select id="cn" wire:model="count" class="input">@for ($i = 2; $i <= config('kampus.max_installments'); $i++)<option value="{{ $i }}">{{ $i }} kali (bulanan)</option>@endfor</select></div>
            <div><label class="label" for="rs">Alasan</label><textarea id="rs" wire:model="reason" rows="4" class="input" placeholder="Mis. orang tua baru pensiun, penghasilan keluarga turun"></textarea></div>
            <div class="flex justify-end gap-2"><button type="button" wire:click="$set('requestBillId', null)" class="btn-secondary">Batal</button><button type="submit" class="btn-primary">Ajukan</button></div>
        </form>
    </x-modal>
</div>
