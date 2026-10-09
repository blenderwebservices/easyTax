<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sincronizaciones_sat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('fecha_sincronizacion');
            $table->integer('facturas_ingreso_descargadas')->default(0);
            $table->integer('facturas_egreso_descargadas')->default(0);
            $table->enum('estado', ['completada', 'en_progreso', 'error'])->default('completada');
            $table->string('mensaje');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sincronizaciones_sat');
    }
};
