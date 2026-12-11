<div>
    <x-page-header title="Pelamar" subtitle="Seleksi berurutan: berkas → tes tertulis → wawancara → penawaran → diterima.">
        <x-slot:actions>
            <select wire:model.live="opening" class="input w-auto" aria-label="Lowongan"><option value="">Semua lowongan</option>@foreach ($openings as $o)<option value="{{ $o->id }}">{{ $o->title }} ({{ $o->applications_count }})</option>@endforeach</select>
        </x-slot:actions>
    </x-page-header>
    <div class="flex gap-4 overflow-x-auto pb-4">
        @foreach ($columns as $stage => $col)
            <section class="w-64 shrink-0">
                <h2 class="mb-2 flex items-center justify-between px-1 text-sm font-semibold text-slate-700"><span>{{ $col['label'] }}</span><span class="tabular-nums text-slate-400">{{ $col['items']->count() }}</span></h2>
                <ul class="space-y-2">
                    @forelse ($col['items'] as $a)
                        <li><a href="{{ route('hr.application', $a) }}" wire:navigate class="card block p-3 hover:ring-2 hover:ring-indigo-500">
                            <div class="font-medium">{{ $a->user->name }}</div>
                            <div class="text-xs text-slate-500">{{ $a->opening->title }}</div>
                            <div class="mt-1 text-xs text-slate-500">{{ $a->education }} · {{ $a->institution }}@if ($a->gpa) · IPK {{ number_format($a->gpa, 2, ',', '') }}@endif</div>
                            @if ($a->test_score !== null || $a->interview_score !== null)<div class="mt-1 text-xs text-slate-600">@if ($a->test_score !== null)Tes {{ (float) $a->test_score }}@endif @if ($a->interview_score !== null)· Wawancara {{ (float) $a->interview_score }}@endif</div>@endif
                        </a></li>
                    @empty
                        <li class="rounded-xl border border-dashed border-slate-300 p-3 text-center text-xs text-slate-400">Kosong</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </div>
</div>
