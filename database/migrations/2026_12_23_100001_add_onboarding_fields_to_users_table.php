<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
            $table->string('country', 80)->default('México')->after('phone');
            $table->string('profile_type', 30)->default('taxpayer')->after('country');
            $table->string('referral_code', 50)->nullable()->after('profile_type');
            $table->timestamp('terms_accepted_at')->nullable()->after('referral_code');
            $table->boolean('is_admin')->default(false)->after('terms_accepted_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'country',
                'profile_type',
                'referral_code',
                'terms_accepted_at',
                'is_admin',
            ]);
        });
    }
};
