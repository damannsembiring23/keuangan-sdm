<x-layouts.public title="Lowongan kerja" description="Lowongan dosen dan tenaga kependidikan yang sedang dibuka.">
    <section class="bg-[#1c2554] text-white">
        <div class="mx-auto max-w-6xl px-5 py-14">
            <h1 class="font-display text-4xl font-semibold tracking-tight sm:text-5xl">Lowongan kerja</h1>
            <p class="mt-3 max-w-2xl text-lg text-[#cfd4f2]">Bergabung sebagai dosen atau tenaga kependidikan. Lamar daring, lalu pantau setiap tahap seleksi dari akun Anda.</p>
        </div>
    </section>
    <div class="mx-auto max-w-6xl px-5 py-12">
        <ul class="divide-y divide-[#e5e7eb] border-y border-[#e5e7eb]">
            @forelse ($open as $o)
                <li><a href="{{ route('public.job', $o->slug) }}" class="group grid gap-2 py-6 sm:grid-cols-[1fr_12rem] sm:items-center">
                    <span><span class="text-sm text-[#6b7280]">{{ $o->kindLabel() }} · {{ $o->unit }}</span><span class="mt-1 block font-display text-2xl font-semibold text-[#1c2554] group-hover:text-[#3730a3]">{{ $o->title }}</span><span class="mt-1 block text-[#4b5563]">{{ \Illuminate\Support\Str::limit($o->description, 160) }}</span></span>
                    <span class="text-sm sm:text-right"><span class="block text-[#6b7280]">Ditutup</span><span class="font-semibold text-[#1c2554]">{{ $o->closes_on->translatedFormat('j F Y') }}</span></span>
                </a></li>
            @empty
                <li class="py-10 text-lg text-[#4b5563]">Belum ada lowongan yang dibuka. Pantau halaman ini secara berkala.</li>
            @endforelse
        </ul>
        @if ($closed->isNotEmpty())
            <h2 class="mt-12 font-display text-xl font-semibold text-[#1c2554]">Baru ditutup</h2>
            <ul class="mt-3 space-y-1 text-[#6b7280]">@foreach ($closed as $o)<li>{{ $o->title }} · {{ $o->closes_on->translatedFormat('j M Y') }}</li>@endforeach</ul>
        @endif
    </div>
</x-layouts.public>
