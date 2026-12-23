<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->index(['role', 'status'], 'users_role_status_idx');
        });

        Schema::table('job_vacancies', function (Blueprint $table): void {
            $table->index(['approval_status', 'status', 'application_deadline', 'created_at'], 'jv_published_feed_idx');
            $table->index(['institution_id', 'status'], 'jv_institution_status_idx');
        });

        Schema::table('professional_profiles', function (Blueprint $table): void {
            $table->index(['is_public', 'is_verified', 'years_of_experience'], 'pp_directory_sort_idx');
            $table->index(['is_public', 'region_id', 'availability_status'], 'pp_directory_filter_idx');
        });

        Schema::table('professional_licenses', function (Blueprint $table): void {
            $table->index(['professional_profile_id', 'status', 'expiry_date'], 'pl_profile_status_expiry_idx');
        });

        Schema::table('job_applications', function (Blueprint $table): void {
            $table->index(['job_vacancy_id', 'status', 'applied_at'], 'ja_vacancy_status_applied_idx');
            $table->index(['professional_profile_id', 'status'], 'ja_profile_status_idx');
        });

        Schema::table('institutions', function (Blueprint $table): void {
            $table->index(['verification_status', 'created_at'], 'inst_verification_created_idx');
        });

        Schema::table('blog_posts', function (Blueprint $table): void {
            $table->index(['status', 'published_at'], 'bp_status_published_idx');
        });

        Schema::table('email_verification_codes', function (Blueprint $table): void {
            $table->index(['user_id', 'purpose', 'verified_at', 'created_at'], 'evc_user_purpose_verified_idx');
        });

        Schema::create('login_attempts', function (Blueprint $table): void {
            $table->id();
            $table->string('email')->index();
            $table->string('ip_address', 45)->index();
            $table->string('user_agent', 255)->nullable();
            $table->boolean('successful')->default(false)->index();
            $table->boolean('locked_out')->default(false)->index();
            $table->timestamp('attempted_at')->useCurrent()->index();

            $table->index(['email', 'ip_address', 'attempted_at'], 'la_email_ip_time_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_attempts');

        Schema::table('email_verification_codes', function (Blueprint $table): void {
            $table->dropIndex('evc_user_purpose_verified_idx');
        });

        Schema::table('blog_posts', function (Blueprint $table): void {
            $table->dropIndex('bp_status_published_idx');
        });

        Schema::table('institutions', function (Blueprint $table): void {
            $table->dropIndex('inst_verification_created_idx');
        });

        Schema::table('job_applications', function (Blueprint $table): void {
            $table->dropIndex('ja_vacancy_status_applied_idx');
            $table->dropIndex('ja_profile_status_idx');
        });

        Schema::table('professional_licenses', function (Blueprint $table): void {
            $table->dropIndex('pl_profile_status_expiry_idx');
        });

        Schema::table('professional_profiles', function (Blueprint $table): void {
            $table->dropIndex('pp_directory_sort_idx');
            $table->dropIndex('pp_directory_filter_idx');
        });

        Schema::table('job_vacancies', function (Blueprint $table): void {
            $table->dropIndex('jv_published_feed_idx');
            $table->dropIndex('jv_institution_status_idx');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_role_status_idx');
        });
    }
};
