@php $jobs = \App\Models\JobOpening::visible()->whereDate('closes_on', '>=', now())->orderBy('closes_on')->take(3)->get(); @endphp
<div class="self-center rounded-2xl bg-white p-6 text-[#1f2a37] shadow-2xl shadow-black/30 sm:p-8">
    <h2 class="font-display text-xl font-semibold text-[#1c2554]">Lowongan dibuka</h2>
    <ul class="mt-4 divide-y divide-[#e5e7eb]">
        @forelse ($jobs as $o)
            <li><a href="{{ route('public.job', $o->slug) }}" class="block py-3 hover:text-[#3730a3]"><span class="block font-semibold">{{ $o->title }}</span><span class="text-sm text-[#6b7280]">{{ $o->unit }} · s.d. {{ $o->closes_on->translatedFormat('j M Y') }}</span></a></li>
        @empty
            <li class="py-3 text-[#6b7280]">Belum ada lowongan yang dibuka.</li>
        @endforelse
    </ul>
</div>
