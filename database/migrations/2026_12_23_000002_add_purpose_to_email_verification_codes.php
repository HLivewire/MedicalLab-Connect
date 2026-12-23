<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_verification_codes', function (Blueprint $table): void {
            $table->string('purpose', 32)->default('email_verify')->after('email')->index();
        });
    }

    public function down(): void
    {
        Schema::table('email_verification_codes', function (Blueprint $table): void {
            $table->dropColumn('purpose');
        });
    }
};
