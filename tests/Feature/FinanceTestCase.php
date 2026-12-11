<?php

namespace Tests\Feature;

use App\Models\CashAccount;
use App\Models\CashCategory;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

abstract class FinanceTestCase extends KampusTestCase
{
    protected User $fin;

    protected User $head;

    protected User $hr;

    protected CashAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['payment.mode' => 'simulation']);
        $this->fin = $this->staff('keu@kampus.test', 'staf-keuangan');
        $this->head = $this->staff('kabag@kampus.test', 'kepala-keuangan');
        $this->hr = $this->staff('sdm@kampus.test', 'staf-sdm');
        CashAccount::create(['name' => 'Kas kecil', 'kind' => 'cash', 'opening_balance' => 1000000]);
        $this->bank = CashAccount::create(['name' => 'Bank Nusantara · rekening penerimaan', 'kind' => 'bank', 'opening_balance' => 500000000]);
        foreach ([['UKT', 'UKT', 'in'], ['GAJI', 'Gaji', 'out'], ['ATK', 'ATK', 'out']] as [$c, $n, $d]) {
            CashCategory::create(['code' => $c, 'name' => $n, 'direction' => $d]);
        }
    }

    protected function staff(string $email, string $role): User
    {
        $u = User::create(['name' => ucfirst(strtok($email, '@')), 'email' => $email, 'password' => 'Rahasia123', 'is_active' => true]);
        $u->assignRole($role);

        return $u;
    }

    protected function student(string $nim = '2257201001', int $group = 3, string $status = 'active'): Student
    {
        $u = User::create(['name' => 'Mhs '.$nim, 'email' => $nim.'@student.kampus.test', 'password' => 'Rahasia123', 'is_active' => true]);
        $u->assignRole('mahasiswa');

        return Student::create(['user_id' => $u->id, 'nim' => $nim, 'name' => 'Mhs '.$nim, 'study_program_id' => StudyProgram::first()->id, 'entry_year' => 2022, 'ukt_group' => $group, 'status' => $status]);
    }
}
