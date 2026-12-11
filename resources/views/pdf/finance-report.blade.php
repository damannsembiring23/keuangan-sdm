@use('App\Support\Format')
@php $totalIn = $in->sum(); $totalOut = $out->sum(); @endphp
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8">@include('pdf.partials.style')</head>
<body>
@include('pdf.partials.kop')
<h1 class="center">LAPORAN ARUS KAS</h1>
<p class="center small">{{ $start->translatedFormat('F Y') }} – {{ $end->translatedFormat('F Y') }}</p>
<table class="lines" style="margin-top: 4mm;">
    <tr><td class="bold">Saldo awal</td><td class="right bold">{{ Format::rupiah($opening) }}</td></tr>
    <tr><th colspan="2">Penerimaan</th></tr>
    @foreach ($in as $n => $a)<tr><td style="padding-left: 6mm;">{{ $n }}</td><td class="right">{{ Format::rupiah($a) }}</td></tr>@endforeach
    <tr><td class="bold">Total penerimaan</td><td class="right bold">{{ Format::rupiah($totalIn) }}</td></tr>
    <tr><th colspan="2">Pengeluaran</th></tr>
    @foreach ($out as $n => $a)<tr><td style="padding-left: 6mm;">{{ $n }}</td><td class="right">({{ Format::rupiah($a) }})</td></tr>@endforeach
    <tr><td class="bold">Total pengeluaran</td><td class="right bold">({{ Format::rupiah($totalOut) }})</td></tr>
    <tr><td class="bold">Saldo akhir</td><td class="right bold">{{ Format::rupiah($opening + $totalIn - $totalOut) }}</td></tr>
</table>
<h2>Per bulan</h2>
<table class="lines"><thead><tr><th>Bulan</th><th class="right">Masuk</th><th class="right">Keluar</th><th class="right">Selisih</th></tr></thead><tbody>
    @foreach ($months as $m)<tr><td>{{ $m['label'] }}</td><td class="right">{{ Format::rupiah($m['in']) }}</td><td class="right">{{ Format::rupiah($m['out']) }}</td><td class="right">{{ Format::rupiah($m['in'] - $m['out']) }}</td></tr>@endforeach
</tbody></table>
<h2>Piutang UKT</h2>
<table class="lines"><thead><tr><th>Semester</th><th class="right">Tagihan</th><th class="right">Sisa</th></tr></thead><tbody>
    @forelse ($receivable as $t => $r)<tr><td>{{ $t }}</td><td class="right">{{ $r['count'] }}</td><td class="right">{{ Format::rupiah($r['amount']) }}</td></tr>@empty<tr><td colspan="3" class="center muted">Tidak ada piutang.</td></tr>@endforelse
</tbody></table>
</body>
</html>
