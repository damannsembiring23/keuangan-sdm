@use('App\Support\Format')
<section id="biaya" class="mx-auto max-w-6xl scroll-mt-24 px-5 py-20">
    <h2 class="font-display text-3xl font-semibold tracking-tight text-[#1c2554] sm:text-4xl">Biaya kuliah per semester</h2>
    <p class="mt-3 max-w-2xl text-lg text-[#4b5563]">Uang kuliah tunggal (UKT) ditetapkan per kelompok sesuai kemampuan ekonomi keluarga. Tagihan bisa dicicil hingga {{ config('kampus.max_installments') }} kali dan dibayar dengan QRIS dari aplikasi bank mana pun.</p>
    <table class="mt-8 w-full max-w-xl text-left">
        <thead><tr class="border-b-2 border-[#1c2554] text-sm text-[#6b7280]"><th class="py-2 font-medium">Kelompok</th><th class="py-2 text-right font-medium">Per semester</th></tr></thead>
        <tbody>
            @foreach (config('kampus.ukt_rates') as $g => $rate)
                <tr class="border-b border-[#e5e7eb]"><td class="py-3 text-lg">Kelompok {{ $g }}</td><td class="py-3 text-right font-display text-xl font-semibold tabular-nums text-[#1c2554]">{{ Format::rupiah($rate) }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <p class="mt-4 text-sm text-[#6b7280]">Biaya cuti akademik {{ Format::rupiah(config('kampus.leave_fee')) }} per semester. Keterlambatan dikenai denda {{ Format::rupiah(config('kampus.late_fee')) }} per angsuran.</p>
</section>
