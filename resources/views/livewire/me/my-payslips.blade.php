@use('App\Support\Format')
<div>
    <x-page-header title="Slip gaji" :subtitle="$employee->nip.' · '.$employee->position.' · '.$employee->unit" />
    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Periode</th><th class="text-right">Bruto</th><th class="text-right">Potongan</th><th class="text-right">Diterima</th><th>Dibayar</th><th></th></tr></thead>
            <tbody>
                @forelse ($slips as $s)
                    <tr>
                        <td class="font-medium">{{ $s->run->label() }}</td>
                        <td class="text-right tabular-nums">{{ Format::rupiah($s->gross) }}</td>
                        <td class="text-right tabular-nums text-slate-600">{{ Format::rupiah($s->deductions) }}</td>
                        <td class="text-right font-semibold tabular-nums">{{ Format::rupiah($s->net) }}</td>
                        <td class="text-sm">{{ $s->run->paid_at?->translatedFormat('j M Y') }}</td>
                        <td class="text-right"><a href="{{ route('payslips.pdf', $s) }}" target="_blank" class="text-sm text-indigo-700 hover:underline">Unduh PDF</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada slip gaji yang dibayarkan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-sm text-slate-500">Slip tampil setelah gaji periode tersebut dibayarkan. PPh 21 di slip adalah perkiraan; bukti potong resmi diterbitkan terpisah.</p>
</div>
