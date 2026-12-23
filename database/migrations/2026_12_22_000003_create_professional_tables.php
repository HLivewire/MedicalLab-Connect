<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('professional_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('cadre', 60)->nullable()->index();
            $table->string('headline', 180)->nullable();
            $table->text('bio')->nullable();
            $table->unsignedSmallInteger('years_of_experience')->default(0)->index();
            $table->string('highest_qualification', 100)->nullable()->index();
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->string('availability_status', 40)->default('available')->index();
            $table->string('profile_photo_path')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->boolean('is_public')->default(true)->index();
            $table->boolean('is_verified')->default(false)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('professional_specialization', function (Blueprint $table): void {
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('specialization_id')->constrained()->cascadeOnDelete();
            $table->primary(['professional_profile_id', 'specialization_id'], 'prof_spec_primary');
        });

        Schema::create('professional_skill', function (Blueprint $table): void {
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->primary(['professional_profile_id', 'skill_id'], 'prof_skill_primary');
        });

        Schema::create('educations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->string('institution_name');
            $table->string('qualification_level', 80);
            $table->string('field_of_study');
            $table->unsignedSmallInteger('start_year')->nullable();
            $table->unsignedSmallInteger('end_year')->nullable();
            $table->string('certificate_path')->nullable();
            $table->string('verification_status', 30)->default('pending')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('work_experiences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->string('organization_name');
            $table->string('job_title');
            $table->string('department')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->text('responsibilities')->nullable();
            $table->timestamps();
        });

        Schema::create('professional_licenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->string('regulatory_body', 120)->default('Health Laboratory Practitioners Council (HLPC)');
            $table->string('registration_number', 80)->unique();
            $table->string('license_number', 80)->nullable();
            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable()->index();
            $table->string('status', 30)->default('pending_verification')->index();
            $table->string('document_path')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->unsignedSmallInteger('last_reminder_days')->nullable();
            $table->timestamps();
        });

        Schema::create('professional_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40)->index();
            $table->string('title');
            $table->string('original_name');
            $table->string('disk', 30)->default('local');
            $table->string('file_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('verification_status', 30)->default('pending')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('professional_documents');
        Schema::dropIfExists('professional_licenses');
        Schema::dropIfExists('work_experiences');
        Schema::dropIfExists('educations');
        Schema::dropIfExists('professional_skill');
        Schema::dropIfExists('professional_specialization');
        Schema::dropIfExists('professional_profiles');
    }
};
