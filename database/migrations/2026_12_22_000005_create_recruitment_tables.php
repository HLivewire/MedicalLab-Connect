<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_vacancies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->foreignId('specialization_id')->nullable()->constrained()->nullOnDelete();
            $table->string('cadre_required', 60)->nullable()->index();
            $table->string('employment_type', 30)->default('full_time')->index();
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->text('description');
            $table->text('requirements');
            $table->unsignedSmallInteger('min_experience_years')->default(0);
            $table->decimal('salary_min', 14, 2)->nullable();
            $table->decimal('salary_max', 14, 2)->nullable();
            $table->string('salary_currency', 10)->default('TZS');
            $table->boolean('show_salary')->default(true);
            $table->boolean('require_active_license')->default(true);
            $table->date('application_deadline')->index();
            $table->string('approval_status', 30)->default('pending')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('status', 30)->default('open')->index();
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('job_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_vacancy_id')->constrained()->cascadeOnDelete();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cv_document_id')->nullable()->constrained('professional_documents')->nullOnDelete();
            $table->text('cover_letter')->nullable();
            $table->string('status', 40)->default('submitted')->index();
            $table->text('employer_notes')->nullable();
            $table->timestamp('applied_at')->useCurrent();
            $table->timestamps();

            $table->unique(['job_vacancy_id', 'professional_profile_id'], 'job_app_unique');
        });

        Schema::create('application_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('candidate_shortlists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_vacancy_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['institution_id', 'professional_profile_id', 'job_vacancy_id'], 'shortlist_unique');
        });

        Schema::create('saved_jobs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_vacancy_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['professional_profile_id', 'job_vacancy_id'], 'saved_jobs_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_jobs');
        Schema::dropIfExists('candidate_shortlists');
        Schema::dropIfExists('application_status_histories');
        Schema::dropIfExists('job_applications');
        Schema::dropIfExists('job_vacancies');
    }
};
