<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;

/** Ctrl K: staf keuangan mencari mahasiswa (NIM/nama), staf SDM mencari pegawai. */
class AppSearch
{
    public static function label(): string
    {
        return 'Data';
    }

    public static function placeholder(): string
    {
        return 'Cari menu, NIM, atau nama…';
    }

    /** @return Collection<int, array{label: string, sub: string, url: string}> */
    public static function search(User $user, string $term): Collection
    {
        $like = '%'.mb_strtolower($term).'%';
        $out = collect();
        if ($user->can('finance.manage')) {
            $out = $out->merge(Student::with('studyProgram')->where(fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', [$like])->orWhere('nim', 'like', $term.'%'))->take(6)->get()
                ->map(fn ($s) => ['label' => $s->name, 'sub' => $s->nim.' · '.$s->studyProgram->name, 'url' => route('finance.bills', ['q' => $s->nim])]));
        }
        if ($user->can('hr.manage')) {
            $out = $out->merge(Employee::where(fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', [$like])->orWhere('nip', 'like', $term.'%'))->take(6)->get()
                ->map(fn ($e) => ['label' => $e->name, 'sub' => $e->nip.' · '.$e->position, 'url' => route('hr.employees', ['search' => $e->nip])]));
        }

        return $out;
    }
}
