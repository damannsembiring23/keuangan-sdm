<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------- Keuangan mahasiswa ----------
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('nim', 20)->unique();
            $table->string('name', 150);
            $table->foreignId('study_program_id')->constrained();
            $table->unsignedSmallInteger('entry_year');
            $table->unsignedTinyInteger('ukt_group')->default(3);
            $table->string('status', 12)->default('active');
            $table->timestamps();
        });

        Schema::create('scholarships', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('sponsor', 120)->nullable();
            $table->string('kind', 10)->default('percent');
            $table->unsignedInteger('value');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('student_scholarships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scholarship_id')->constrained()->cascadeOnDelete();
            $table->string('term', 30);
            $table->string('note', 200)->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'term']);
        });

        Schema::create('tuition_bills', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('term', 30);
            $table->unsignedBigInteger('base_amount');
            $table->unsignedBigInteger('discount')->default(0);
            $table->foreignId('scholarship_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->date('due_on');
            $table->string('status', 10)->default('unpaid');
            $table->string('installment_status', 10)->default('none');
            $table->unsignedTinyInteger('installment_count')->nullable();
            $table->text('installment_reason')->nullable();
            $table->text('installment_note')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'term']);
            $table->index(['term', 'status']);
        });

        Schema::create('bill_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tuition_bill_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('seq');
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('fine')->default(0);
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->date('due_on');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->unique(['tuition_bill_id', 'seq']);
        });

        Schema::create('bill_payments', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('tuition_bill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bill_installment_id')->constrained()->cascadeOnDelete();
            $table->string('method', 10);
            $table->unsignedBigInteger('amount');
            $table->string('reference', 100)->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at');
            $table->timestamps();
        });

        // ---------- Kas & bank ----------
        Schema::create('cash_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('kind', 10)->default('bank');
            $table->string('account_number', 40)->nullable();
            $table->bigInteger('opening_balance')->default(0);
            $table->timestamps();
        });

        Schema::create('cash_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->string('direction', 3);
            $table->timestamps();
        });

        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->date('date');
            $table->foreignId('cash_account_id')->constrained();
            $table->foreignId('cash_category_id')->constrained();
            $table->string('direction', 3);
            $table->unsignedBigInteger('amount');
            $table->string('description', 250);
            $table->string('reference', 100)->nullable();
            $table->string('attachment_path')->nullable();
            $table->nullableMorphs('source');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['date', 'direction']);
        });

        // ---------- SDM & penggajian ----------
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('nip', 30)->unique();
            $table->string('name', 150);
            $table->string('kind', 10);
            $table->string('position', 100);
            $table->string('unit', 100);
            $table->date('join_date');
            $table->string('status', 10)->default('active');
            $table->string('bank_name', 50)->nullable();
            $table->string('bank_account', 40)->nullable();
            $table->string('npwp', 30)->nullable();
            $table->string('ptkp', 4)->default('TK0');
            $table->unsignedBigInteger('base_salary');
            $table->unsignedBigInteger('position_allowance')->default(0);
            $table->unsignedBigInteger('functional_allowance')->default(0);
            $table->unsignedBigInteger('transport_allowance')->default(0);
            $table->unsignedInteger('sks_rate')->default(0);
            $table->unsignedInteger('overtime_rate')->default(0);
            $table->timestamps();
        });

        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->char('period', 7)->unique();
            $table->string('status', 10)->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('cash_account_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained();
            $table->string('number', 30)->unique();
            $table->decimal('extra_sks', 5, 1)->default(0);
            $table->decimal('overtime_hours', 5, 1)->default(0);
            $table->unsignedBigInteger('other_deduction')->default(0);
            $table->string('other_deduction_note', 100)->nullable();
            $table->json('lines');
            $table->unsignedBigInteger('gross');
            $table->unsignedBigInteger('deductions');
            $table->unsignedBigInteger('net');
            $table->timestamps();
            $table->unique(['payroll_run_id', 'employee_id']);
        });

        // ---------- Rekrutmen ----------
        Schema::create('job_openings', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 150)->unique();
            $table->string('title', 150);
            $table->string('kind', 10);
            $table->string('unit', 100);
            $table->text('description');
            $table->text('requirements');
            $table->unsignedTinyInteger('quota')->default(1);
            $table->date('opens_on');
            $table->date('closes_on');
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('job_opening_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('phone', 20);
            $table->string('education', 10);
            $table->string('institution', 150);
            $table->decimal('gpa', 3, 2)->nullable();
            $table->unsignedTinyInteger('experience_years')->default(0);
            $table->text('cover_letter');
            $table->string('cv_path');
            $table->string('cv_name');
            $table->string('stage', 12)->default('applied');
            $table->decimal('test_score', 5, 2)->nullable();
            $table->decimal('interview_score', 5, 2)->nullable();
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['job_opening_id', 'user_id']);
        });

        Schema::create('application_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
            $table->string('stage', 12);
            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['application_logs', 'job_applications', 'job_openings', 'payslips', 'payroll_runs', 'employees', 'cash_transactions', 'cash_categories', 'cash_accounts', 'bill_payments', 'bill_installments', 'tuition_bills', 'student_scholarships', 'scholarships', 'students'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
