@use('App\Support\Format')
<div>
    <x-page-header :title="'Penggajian '.$r->label()" :subtitle="'Disusun '.($creator?->name ?? '-').($r->approver ? ' · disetujui '.$r->approver->name.' '.$r->approved_at->format('d/m/Y H:i') : '').($r->paid_at ? ' · dibayar '.$r->paid_at->format('d/m/Y').' dari '.$r->account?->name : '')">
        <x-slot:actions>
            <span class="badge {{ $r->statusColor() }} self-center">{{ $r->statusLabel() }}</span>
            <a href="{{ route('hr.payroll.bank', $r) }}" class="btn-secondary">Daftar transfer bank</a>
            <a href="{{ route('hr.payroll.recap', $r) }}" class="btn-secondary">Rekap Excel</a>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat icon="cash" label="Total bruto" :value="Format::rupiah($totals['gross'])" />
        <x-stat icon="file-text" label="Total potongan" :value="Format::rupiah($totals['deductions'])" />
        <x-stat icon="check" label="Total dibayarkan" :value="Format::rupiah($totals['net'])" />
    </div>

    <div class="card mb-6 flex flex-wrap items-center gap-3 p-4">
        @if ($r->status === 'draft')
            @can('hr.manage')<button type="button" wire:click="recalculate" class="btn-secondary">Hitung ulang dari data pegawai</button>@endcan
            @can('finance.approve')<button type="button" wire:click="approve" wire:confirm="Setujui penggajian {{ $r->label() }} sebesar {{ Format::rupiah($totals['net']) }}?" class="btn-primary">Setujui</button>@endcan
            <p class="text-sm text-slate-500">Isi kelebihan SKS (dosen), lembur (tendik), dan potongan lain, lalu minta kepala keuangan menyetujui. Penyetuju harus orang yang berbeda.</p>
        @elseif ($r->status === 'approved')
            @can('finance.approve')
                <select wire:model="accountId" class="input w-auto" aria-label="Rekening sumber">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }} · {{ Format::rupiah($a->balance()) }}</option>@endforeach</select>
                <button type="button" wire:click="pay" wire:confirm="Tandai gaji {{ $r->label() }} sudah ditransfer? Kas keluar {{ Format::rupiah($totals['net']) }} akan dicatat." class="btn-primary">Tandai sudah dibayar</button>
                <button type="button" wire:click="reopen" class="btn-secondary">Buka kembali</button>
            @else
                <p class="text-sm text-slate-600">Menunggu kepala keuangan membayarkan.</p>
            @endcan
        @else
            <p class="text-sm text-emerald-700">Sudah dibayar. Slip gaji tersedia di akun masing-masing pegawai.</p>
        @endif
    </div>

    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Pegawai</th><th class="w-24">SKS lebih</th><th class="w-24">Lembur (jam)</th><th class="w-56">Potongan lain</th><th class="text-right">Bruto</th><th class="text-right">Potongan</th><th class="text-right">Neto</th><th></th></tr></thead>
            <tbody>
                @foreach ($slips as $s)
                    <tr wire:key="s-{{ $s->id }}">
                        <td><button type="button" wire:click="$set('detailId', {{ $s->id }})" class="text-left font-medium hover:text-indigo-700">{{ $s->employee->name }}</button><div class="text-xs text-slate-500">{{ $s->employee->position }} · {{ $s->employee->kind === 'dosen' ? 'Dosen' : 'Tendik' }}</div></td>
                        @if ($r->status === 'draft' && auth()->user()->can('hr.manage'))
                            <td>@if ($s->employee->kind === 'dosen')<input type="number" step="0.5" min="0" wire:model="inputs.{{ $s->id }}.extra_sks" class="input py-1 text-right" aria-label="SKS lebih {{ $s->employee->name }}">@endif</td>
                            <td><input type="number" step="0.5" min="0" wire:model="inputs.{{ $s->id }}.overtime_hours" class="input py-1 text-right" aria-label="Lembur {{ $s->employee->name }}"></td>
                            <td><div class="flex gap-1"><input type="number" min="0" wire:model="inputs.{{ $s->id }}.other_deduction" class="input w-24 py-1 text-right" aria-label="Potongan {{ $s->employee->name }}"><input wire:model="inputs.{{ $s->id }}.other_deduction_note" class="input py-1" placeholder="keterangan" aria-label="Keterangan potongan"></div></td>
                        @else
                            <td class="tabular-nums">{{ $s->extra_sks ?: '' }}</td><td class="tabular-nums">{{ $s->overtime_hours ?: '' }}</td><td class="text-sm">{{ $s->other_deduction ? Format::rupiah($s->other_deduction).' '.$s->other_deduction_note : '' }}</td>
                        @endif
                        <td class="text-right tabular-nums">{{ Format::rupiah($s->gross, false) }}</td>
                        <td class="text-right tabular-nums text-slate-600">{{ Format::rupiah($s->deductions, false) }}</td>
                        <td class="text-right font-semibold tabular-nums">{{ Format::rupiah($s->net, false) }}</td>
                        <td class="text-right whitespace-nowrap">
                            @if ($r->status === 'draft' && auth()->user()->can('hr.manage'))<button type="button" wire:click="saveSlip({{ $s->id }})" class="btn-secondary btn-sm">Simpan</button>@endif
                            <a href="{{ route('payslips.pdf', $s) }}" target="_blank" class="text-sm text-indigo-700 hover:underline">PDF</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-modal :show="(bool) $detail" :title="'Rincian slip · '.($detail?->employee->name ?? '')" close="$set('detailId', null)">
        @if ($detail)
            <div class="grid gap-6 text-sm sm:grid-cols-2">
                @foreach (['earnings' => 'Penghasilan', 'deductions' => 'Potongan'] as $k => $label)
                    <div>
                        <h4 class="font-semibold">{{ $label }}</h4>
                        <ul class="mt-2 space-y-1">@foreach ($detail->lines[$k] as [$name, $amount])<li class="flex justify-between gap-3"><span class="text-slate-600">{{ $name }}</span><span class="tabular-nums">{{ Format::rupiah($amount, false) }}</span></li>@endforeach</ul>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 flex justify-between border-t border-slate-200 pt-3 font-semibold"><span>Diterima</span><span class="tabular-nums">{{ Format::rupiah($detail->net) }}</span></div>
            <p class="mt-2 text-xs text-slate-500">{{ $detail->employee->bank_name }} {{ $detail->employee->bank_account }} · PTKP {{ $detail->employee->ptkp }}</p>
        @endif
    </x-modal>
</div>
