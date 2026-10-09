<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('declaraciones_mensuales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('folio_declaracion', 30)->unique();
            $table->unsignedTinyInteger('mes');
            $table->unsignedSmallInteger('anio');
            $table->string('regimen_fiscal')->default('actividad_empresarial');
            $table->enum('tipo_declaracion', ['normal', 'complementaria'])->default('normal');
            
            // Cifras base
            $table->decimal('ingresos_totales', 14, 2)->default(0);
            $table->decimal('deducciones_totales', 14, 2)->default(0);
            $table->decimal('retenciones_isr', 14, 2)->default(0);
            $table->decimal('retenciones_iva', 14, 2)->default(0);

            // Cálculo ISR
            $table->decimal('base_gravable_isr', 14, 2)->default(0);
            $table->decimal('tasa_isr_aplicada', 5, 2)->default(30.00); // 30% act empresarial, 1.0-2.5% resico
            $table->decimal('isr_determinado', 14, 2)->default(0);
            $table->decimal('isr_a_pagar', 14, 2)->default(0);

            // Cálculo IVA
            $table->decimal('iva_trasladado', 14, 2)->default(0);
            $table->decimal('iva_acreditable', 14, 2)->default(0);
            $table->decimal('iva_a_pagar', 14, 2)->default(0);

            // Total consolidado
            $table->decimal('total_a_pagar', 14, 2)->default(0);

            // Estado y recepción SAT
            $table->enum('estado', ['borrador', 'calculada', 'presentada', 'pagada'])->default('borrador');
            $table->string('folio_recepcion_sat', 50)->nullable();
            $table->string('linea_captura_sat', 60)->nullable();
            $table->dateTime('fecha_presentacion')->nullable();
            $table->date('fecha_limite_pago')->nullable();
            $table->text('sello_digital_sat')->nullable();
            $table->text('cadena_original')->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'mes', 'anio']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('declaraciones_mensuales');
    }
};
