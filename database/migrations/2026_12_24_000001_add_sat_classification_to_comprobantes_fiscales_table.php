<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comprobantes_fiscales', function (Blueprint $table) {
            $table->string('tipo_comprobante_sat', 2)->default('I')->after('tipo');
            $table->string('complemento', 30)->nullable()->after('tipo_comprobante_sat');
            $table->decimal('monto_pagado', 14, 2)->nullable()->after('total');

            $table->index(['user_id', 'tipo_comprobante_sat']);
            $table->index(['user_id', 'estado_sat']);
        });
    }

    public function down(): void
    {
        Schema::table('comprobantes_fiscales', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'tipo_comprobante_sat']);
            $table->dropIndex(['user_id', 'estado_sat']);
            $table->dropColumn([
                'tipo_comprobante_sat',
                'complemento',
                'monto_pagado',
            ]);
        });
    }
};
