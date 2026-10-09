<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // FIEL / e.Firma (Descarga Masiva y Declaraciones SAT)
            $table->string('fiel_cer_path')->nullable()->after('sat_last_synced_at');
            $table->string('fiel_key_path')->nullable()->after('fiel_cer_path');
            $table->text('fiel_password')->nullable()->after('fiel_key_path');
            $table->boolean('fiel_configurada')->default(true)->after('fiel_password');
            $table->dateTime('fiel_vigencia')->nullable()->after('fiel_configurada');

            // CSD / Certificado de Sello Digital (Emisión y Timbrado CFDI)
            $table->string('csd_cer_path')->nullable()->after('fiel_vigencia');
            $table->string('csd_key_path')->nullable()->after('csd_cer_path');
            $table->text('csd_password')->nullable()->after('csd_key_path');
            $table->string('csd_numero_serie', 30)->nullable()->after('csd_password');
            $table->boolean('csd_configurado')->default(true)->after('csd_numero_serie');
            $table->dateTime('csd_vigencia')->nullable()->after('csd_configurado');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'fiel_cer_path',
                'fiel_key_path',
                'fiel_password',
                'fiel_configurada',
                'fiel_vigencia',
                'csd_cer_path',
                'csd_key_path',
                'csd_password',
                'csd_numero_serie',
                'csd_configurado',
                'csd_vigencia',
            ]);
        });
    }
};
