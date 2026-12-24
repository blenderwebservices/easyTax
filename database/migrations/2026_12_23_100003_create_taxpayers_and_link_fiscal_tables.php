<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxpayers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('rfc', 13);
            $table->string('razon_social')->nullable();
            $table->string('regimen_fiscal')->default('actividad_empresarial');
            $table->string('curp', 18)->nullable();
            $table->string('codigo_postal', 5)->nullable();
            $table->boolean('sat_sync_connected')->default(false);
            $table->timestamp('sat_last_synced_at')->nullable();
            $table->string('fiel_cer_path')->nullable();
            $table->string('fiel_key_path')->nullable();
            $table->text('fiel_password')->nullable();
            $table->boolean('fiel_configurada')->default(false);
            $table->dateTime('fiel_vigencia')->nullable();
            $table->string('csd_cer_path')->nullable();
            $table->string('csd_key_path')->nullable();
            $table->text('csd_password')->nullable();
            $table->string('csd_numero_serie', 30)->nullable();
            $table->boolean('csd_configurado')->default(false);
            $table->dateTime('csd_vigencia')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['owner_user_id', 'rfc']);
            $table->index(['owner_user_id', 'is_active']);
        });

        Schema::table('comprobantes_fiscales', function (Blueprint $table) {
            $table->foreignId('taxpayer_id')->nullable()->after('user_id')->constrained('taxpayers')->nullOnDelete();
        });

        Schema::table('declaraciones_mensuales', function (Blueprint $table) {
            $table->foreignId('taxpayer_id')->nullable()->after('user_id')->constrained('taxpayers')->nullOnDelete();
        });

        Schema::table('sincronizaciones_sat', function (Blueprint $table) {
            $table->foreignId('taxpayer_id')->nullable()->after('user_id')->constrained('taxpayers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sincronizaciones_sat', function (Blueprint $table) {
            $table->dropConstrainedForeignId('taxpayer_id');
        });

        Schema::table('declaraciones_mensuales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('taxpayer_id');
        });

        Schema::table('comprobantes_fiscales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('taxpayer_id');
        });

        Schema::dropIfExists('taxpayers');
    }
};
