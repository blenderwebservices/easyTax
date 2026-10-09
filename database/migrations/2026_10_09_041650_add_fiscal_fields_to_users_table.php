<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('rfc', 13)->nullable()->after('email');
            $table->string('razon_social')->nullable()->after('rfc');
            $table->string('regimen_fiscal')->default('actividad_empresarial')->after('razon_social');
            $table->string('curp', 18)->nullable()->after('regimen_fiscal');
            $table->string('codigo_postal', 5)->nullable()->after('curp');
            $table->boolean('sat_sync_connected')->default(true)->after('codigo_postal');
            $table->timestamp('sat_last_synced_at')->nullable()->after('sat_sync_connected');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'rfc',
                'razon_social',
                'regimen_fiscal',
                'curp',
                'codigo_postal',
                'sat_sync_connected',
                'sat_last_synced_at',
            ]);
        });
    }
};
