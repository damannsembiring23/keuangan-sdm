@use('App\Support\Format')
<div>
    <x-page-header title="Buku kas & bank" subtitle="Penerimaan UKT dan pembayaran gaji tercatat otomatis; transaksi lain dicatat manual dengan bukti.">
        <x-slot:actions>
            <a href="{{ route('finance.cash.export', ['month' => $month]) }}" class="btn-secondary">Ekspor Excel</a>
            <button type="button" wire:click="$set('showForm', true)" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Catat transaksi</button>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($accounts as $a)
            <div class="card card-body"><div class="text-sm text-slate-500">{{ $a->name }}</div><div class="mt-1 text-xl font-semibold tabular-nums">{{ Format::rupiah($a->balance()) }}</div>@if ($a->account_number)<div class="font-mono text-xs text-slate-400">{{ $a->account_number }}</div>@endif</div>
        @endforeach
    </div>

    <div class="card">
        <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 p-4">
            <input type="month" wire:model.live="month" class="input w-auto" aria-label="Bulan">
            <select wire:model.live="account" class="input w-auto" aria-label="Rekening"><option value="">Semua rekening</option>@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
            <select wire:model.live="direction" class="input w-auto" aria-label="Arah"><option value="">Masuk & keluar</option><option value="in">Masuk</option><option value="out">Keluar</option></select>
            <div class="ml-auto flex gap-4 text-sm"><span>Masuk <strong class="tabular-nums text-emerald-700">{{ Format::rupiah($in) }}</strong></span><span>Keluar <strong class="tabular-nums text-rose-700">{{ Format::rupiah($out) }}</strong></span></div>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Tanggal</th><th>Nomor</th><th>Uraian</th><th>Kategori</th><th>Rekening</th><th class="text-right">Masuk</th><th class="text-right">Keluar</th><th></th></tr></thead>
                <tbody>
                    @forelse ($rows as $t)
                        <tr wire:key="t-{{ $t->id }}">
                            <td class="whitespace-nowrap">{{ $t->date->format('d/m/Y') }}</td>
                            <td class="font-mono text-xs">{{ $t->number }}</td>
                            <td>{{ $t->description }}@if ($t->reference)<div class="text-xs text-slate-500">Ref. {{ $t->reference }}</div>@endif @if ($t->attachment_path)<a href="{{ route('cash.attachment', $t) }}" target="_blank" class="text-xs text-indigo-700 hover:underline">bukti</a>@endif</td>
                            <td class="text-sm">{{ $t->category->name }}</td>
                            <td class="text-sm">{{ $t->account->name }}</td>
                            <td class="text-right tabular-nums text-emerald-700">{{ $t->direction === 'in' ? Format::rupiah($t->amount, false) : '' }}</td>
                            <td class="text-right tabular-nums text-rose-700">{{ $t->direction === 'out' ? Format::rupiah($t->amount, false) : '' }}</td>
                            <td class="text-right">@if (! $t->source_type && auth()->user()->can('finance.approve') && $t->date->format('Ym') === now()->format('Ym'))<button type="button" wire:click="delete({{ $t->id }})" wire:confirm="Hapus transaksi {{ $t->number }}?" class="text-xs text-rose-700 hover:underline">hapus</button>@elseif ($t->source_type)<span class="text-xs text-slate-400">otomatis</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center text-slate-500">Tidak ada transaksi pada bulan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4">{{ $rows->links() }}</div>
    </div>

    <x-modal :show="$showForm" title="Catat transaksi kas" close="$set('showForm', false)">
        <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
            <div><label class="label" for="cd">Tanggal</label><input id="cd" type="date" wire:model="form.date" max="{{ now()->toDateString() }}" class="input">@error('form.date')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="ca">Rekening</label><select id="ca" wire:model="form.cash_account_id" class="input"><option value="">Pilih</option>@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>@error('form.cash_account_id')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="cc">Kategori</label><select id="cc" wire:model="form.cash_category_id" class="input"><option value="">Pilih</option><optgroup label="Masuk">@foreach ($categories->where('direction', 'in') as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</optgroup><optgroup label="Keluar">@foreach ($categories->where('direction', 'out') as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</optgroup></select>@error('form.cash_category_id')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="cm">Jumlah (Rp)</label><input id="cm" type="number" min="1" wire:model="form.amount" class="input text-right">@error('form.amount')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-2"><label class="label" for="cu">Uraian</label><input id="cu" wire:model="form.description" class="input" placeholder="Mis. Pembelian kertas dan tinta untuk BAAK">@error('form.description')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="cr">No. bukti / referensi</label><input id="cr" wire:model="form.reference" class="input"></div>
            <div><label class="label" for="cb">Lampiran bukti (PDF/JPG)</label><input id="cb" type="file" wire:model="attachment" class="block w-full text-sm">@error('attachment')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="flex justify-end gap-2 sm:col-span-2"><button type="button" wire:click="$set('showForm', false)" class="btn-secondary">Batal</button><button type="submit" class="btn-primary">Simpan</button></div>
        </form>
    </x-modal>
</div>
