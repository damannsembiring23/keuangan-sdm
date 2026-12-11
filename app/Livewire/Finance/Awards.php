<?php

namespace App\Livewire\Finance;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\Scholarship;
use App\Models\Student;
use App\Models\StudentScholarship;
use App\Models\TuitionBill;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Penerima beasiswa per semester. Dipotongkan saat tagihan semester itu diterbitkan. */
class Awards extends Component
{
    use HandlesBusinessRules;

    #[Url]
    public string $term = '';

    public string $nim = '';

    public string $scholarshipId = '';

    public string $note = '';

    public function mount(): void
    {
        $this->term = $this->term ?: (string) (StudentScholarship::latest('id')->value('term') ?? '');
    }

    public function add(): void
    {
        $this->authorizePermission('finance.manage');
        $this->validate(['term' => ['required', 'regex:/^\d{4}\/\d{4} (Ganjil|Genap)$/'], 'nim' => ['required', 'exists:students,nim'], 'scholarshipId' => ['required', 'exists:scholarships,id']],
            ['nim.exists' => 'NIM tidak ditemukan.', 'term.regex' => 'Format semester: 2026/2027 Ganjil'], ['scholarshipId' => 'beasiswa']);
        $student = Student::where('nim', $this->nim)->first();
        if (StudentScholarship::where('student_id', $student->id)->where('term', $this->term)->exists()) {
            $this->addError('nim', $student->name.' sudah menerima beasiswa pada semester ini.');

            return;
        }
        if (TuitionBill::where('student_id', $student->id)->where('term', $this->term)->exists()) {
            $this->addError('nim', 'Tagihan '.$this->term.' untuk mahasiswa ini sudah terbit; ubah potongan lewat pembatalan dan terbit ulang.');

            return;
        }
        StudentScholarship::create(['student_id' => $student->id, 'scholarship_id' => $this->scholarshipId, 'term' => $this->term, 'note' => $this->note ?: null]);
        $this->reset('nim', 'note');
        $this->dispatch('notify', message: $student->name.' ditambahkan sebagai penerima.');
    }

    public function remove(int $id): void
    {
        $this->authorizePermission('finance.manage');
        $a = StudentScholarship::findOrFail($id);
        if (TuitionBill::where('student_id', $a->student_id)->where('term', $a->term)->exists()) {
            $this->dispatch('notify', message: 'Tagihan semester ini sudah terbit dengan potongan beasiswa.', type: 'error');

            return;
        }
        $a->delete();
    }

    public function render()
    {
        return view('livewire.finance.awards', [
            'rows' => StudentScholarship::with('student.studyProgram', 'scholarship')->when($this->term !== '', fn ($q) => $q->where('term', $this->term))->orderBy('scholarship_id')->get(),
            'scholarships' => Scholarship::where('is_active', true)->orderBy('name')->get(),
            'terms' => StudentScholarship::distinct()->orderByDesc('term')->pluck('term'),
        ])->layout('components.layouts.app')->title('Penerima beasiswa');
    }
}
