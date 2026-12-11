<div>
    <x-page-header title="Penerima beasiswa" subtitle="Tetapkan penerima sebelum tagihan semester diterbitkan; potongan otomatis masuk tagihan." />
    <form wire:submit="add" class="card card-body mb-6 grid gap-3 sm:grid-cols-[10rem_10rem_1fr_1fr_auto] sm:items-end">
        <div><label class="label" for="at">Semester</label><input id="at" wire:model.live.debounce.500ms="term" class="input" placeholder="2026/2027 Genap">@error('term')<p class="error">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="an">NIM</label><input id="an" wire:model="nim" class="input font-mono">@error('nim')<p class="error">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="as">Beasiswa</label><select id="as" wire:model="scholarshipId" class="input"><option value="">Pilih</option>@foreach ($scholarships as $s)<option value="{{ $s->id }}">{{ $s->name }} ({{ $s->valueLabel() }})</option>@endforeach</select>@error('scholarshipId')<p class="error">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="ao">Catatan</label><input id="ao" wire:model="note" class="input" placeholder="Mis. SK Rektor No. …"></div>
        <button type="submit" class="btn-primary">Tambah</button>
    </form>
    <div class="mb-3 flex flex-wrap gap-2">@foreach ($terms as $t)<button type="button" wire:click="$set('term', '{{ $t }}')" class="rounded-full px-3 py-1 text-sm {{ $term === $t ? 'bg-indigo-600 text-white' : 'bg-white ring-1 ring-slate-200' }}">{{ $t }}</button>@endforeach</div>
    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Mahasiswa</th><th>Beasiswa</th><th>Semester</th><th>Catatan</th><th></th></tr></thead>
            <tbody>
                @forelse ($rows as $r)
                    <tr><td><div class="font-medium">{{ $r->student->name }}</div><div class="font-mono text-xs text-slate-500">{{ $r->student->nim }} · {{ $r->student->studyProgram->name }}</div></td><td>{{ $r->scholarship->name }} <span class="text-slate-500">({{ $r->scholarship->valueLabel() }})</span></td><td>{{ $r->term }}</td><td class="text-sm text-slate-600">{{ $r->note }}</td><td class="text-right"><button type="button" wire:click="remove({{ $r->id }})" wire:confirm="Hapus penerima ini?" class="text-sm text-rose-700 hover:underline">Hapus</button></td></tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-slate-500">Belum ada penerima pada semester ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
