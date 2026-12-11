@use('App\Support\Format')
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8">@include('pdf.partials.style')<style>@page { margin: 10mm; } body { font-size: 9pt; } .doc-footer { display: none; }</style></head>
<body>
@include('pdf.partials.kop')
<table><tr><td><h1 style="margin: 0;">SLIP GAJI {{ strtoupper($s->run->label()) }}</h1><div class="small muted">{{ $s->number }} · bersifat rahasia</div></td>
<td class="right small">{{ $e->name }}<br>NIP {{ $e->nip }}<br>{{ $e->position }} · {{ $e->unit }}</td></tr></table>
<table style="margin-top: 4mm;">
    <tr>
        <td style="width: 50%; vertical-align: top; padding-right: 4mm;">
            <table class="lines"><thead><tr><th>Penghasilan</th><th class="right">Rp</th></tr></thead><tbody>
                @foreach ($s->lines['earnings'] as [$n, $a])<tr><td>{{ $n }}</td><td class="right">{{ Format::rupiah($a, false) }}</td></tr>@endforeach
                <tr><td class="bold">Total bruto</td><td class="right bold">{{ Format::rupiah($s->gross, false) }}</td></tr>
            </tbody></table>
        </td>
        <td style="width: 50%; vertical-align: top;">
            <table class="lines"><thead><tr><th>Potongan</th><th class="right">Rp</th></tr></thead><tbody>
                @foreach ($s->lines['deductions'] as [$n, $a])<tr><td>{{ $n }}</td><td class="right">{{ Format::rupiah($a, false) }}</td></tr>@endforeach
                <tr><td class="bold">Total potongan</td><td class="right bold">{{ Format::rupiah($s->deductions, false) }}</td></tr>
            </tbody></table>
        </td>
    </tr>
</table>
<table style="margin-top: 4mm; border: 1pt solid #3730a3;"><tr><td style="padding: 2mm 3mm;" class="bold">DITERIMA</td><td style="padding: 2mm 3mm; font-size: 12pt;" class="right bold">{{ Format::rupiah($s->net) }}</td></tr></table>
<p class="small muted" style="margin-top: 3mm;">Ditransfer ke {{ $e->bank_name }} {{ $e->bank_account }}{{ $s->run->paid_at ? ' pada '.Format::longDate($s->run->paid_at) : '' }}. PTKP {{ $e->ptkp }}. PPh 21 pada slip ini perkiraan; bukti potong resmi diterbitkan terpisah.</p>
</body>
</html>
