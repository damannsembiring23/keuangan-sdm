<x-layouts.public :title="$o->title" :description="\Illuminate\Support\Str::limit($o->description, 155)">
    <div class="mx-auto grid max-w-6xl gap-10 px-5 py-12 lg:grid-cols-[1fr_18rem]">
        <article>
            <a href="{{ route('public.jobs') }}" class="text-sm text-[#3730a3] underline">← Semua lowongan</a>
            <p class="mt-4 text-[#6b7280]">{{ $o->kindLabel() }} · {{ $o->unit }}</p>
            <h1 class="mt-1 font-display text-4xl font-semibold leading-tight text-[#1c2554]">{{ $o->title }}</h1>
            <h2 class="mt-8 font-display text-xl font-semibold text-[#1c2554]">Tentang pekerjaan</h2>
            <p class="mt-2 whitespace-pre-line text-[17px] leading-relaxed">{{ $o->description }}</p>
            <h2 class="mt-8 font-display text-xl font-semibold text-[#1c2554]">Persyaratan</h2>
            <ul class="mt-2 list-disc space-y-1.5 pl-6 text-[17px] leading-relaxed">@foreach (preg_split('/\R/', trim($o->requirements)) as $line)@if (trim($line, " -•\t") !== '')<li>{{ trim($line, " -•\t") }}</li>@endif @endforeach</ul>
        </article>
        <aside class="self-start rounded-2xl border border-[#d9dcf2] p-6">
            <dl class="space-y-3 text-sm">
                <div><dt class="text-[#6b7280]">Kebutuhan</dt><dd class="font-semibold">{{ $o->quota }} orang</dd></div>
                <div><dt class="text-[#6b7280]">Pendaftaran</dt><dd class="font-semibold">{{ $o->opens_on->translatedFormat('j M') }} – {{ $o->closes_on->translatedFormat('j M Y') }}</dd></div>
            </dl>
            @if ($o->isOpen())
                <a href="{{ route('public.apply', $o) }}" class="mt-6 block rounded-full bg-[#f2b63d] px-6 py-3 text-center font-semibold text-[#1c2554] hover:bg-[#ffd27a]">Lamar sekarang</a>
            @else
                <p class="mt-6 rounded-lg bg-[#f3f4f6] p-3 text-center text-sm">Pendaftaran sudah ditutup.</p>
            @endif
        </aside>
    </div>
</x-layouts.public>
