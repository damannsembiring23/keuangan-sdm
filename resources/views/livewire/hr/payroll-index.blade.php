@use('App\Support\Format')
<div>
    <x-page-header title="Penggajian" subtitle="SDM menyusun draf → kepala keuangan menyetujui → dibayarkan dan tercatat di buku kas. Pegawai melihat slip setelah dibayar." />
    @can('hr.manage')
        <form wire:submit="create" class="card card-body mb-6 flex flex-wrap items-end gap-3">
            <div><label class="label" for="pp">Periode</label><input id="pp" type="month" wire:model="period" class="input"></div>
            <button type="submit" class="btn-primary">Buat draf penggajian</button>
            <p class="text-sm text-slate-500">Semua pegawai aktif dimasukkan otomatis dengan gaji pokok dan tunjangan tetapnya.</p>
        </form>
    @endcan
    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Periode</th><th class="text-right">Pegawai</th><th class="text-right">Bruto</th><th class="text-right">Dibayarkan (neto)</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($runs as $r)
                    <tr>
                        <td><a href="{{ route('hr.payroll.show', $r) }}" wire:navigate class="font-medium hover:text-indigo-700">{{ $r->label() }}</a></td>
                        <td class="text-right tabular-nums">{{ $r->payslips_count }}</td>
                        <td class="text-right tabular-nums">{{ Format::rupiah($r->total_gross) }}</td>
                        <td class="text-right font-semibold tabular-nums">{{ Format::rupiah($r->total_net) }}</td>
                        <td><span class="badge {{ $r->statusColor() }}">{{ $r->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-slate-500">Belum ada penggajian.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
