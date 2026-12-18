<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sincronizaciones_sat', function (Blueprint $table) {
            $table->string('sat_request_id', 64)->nullable()->after('user_id');
            $table->string('tipo_descarga', 20)->nullable()->after('sat_request_id');
            $table->string('tipo_solicitud', 20)->nullable()->after('tipo_descarga');
            $table->dateTime('fecha_inicio')->nullable()->after('tipo_solicitud');
            $table->dateTime('fecha_fin')->nullable()->after('fecha_inicio');
            $table->json('package_ids')->nullable()->after('fecha_fin');
        });
    }

    public function down(): void
    {
        Schema::table('sincronizaciones_sat', function (Blueprint $table) {
            $table->dropColumn([
                'sat_request_id',
                'tipo_descarga',
                'tipo_solicitud',
                'fecha_inicio',
                'fecha_fin',
                'package_ids',
            ]);
        });
    }
};
