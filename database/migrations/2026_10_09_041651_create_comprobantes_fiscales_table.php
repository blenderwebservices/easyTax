<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comprobantes_fiscales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('uuid', 36)->unique();
            $table->enum('tipo', ['ingreso', 'egreso', 'retencion'])->default('ingreso');
            $table->string('serie', 20)->nullable();
            $table->string('folio', 20)->nullable();
            $table->string('emisor_rfc', 13);
            $table->string('emisor_nombre');
            $table->string('receptor_rfc', 13);
            $table->string('receptor_nombre');
            $table->date('fecha_emision');
            $table->string('metodo_pago', 5)->default('PUE'); // PUE / PPD
            $table->string('forma_pago', 10)->default('03'); // 01 Efectivo, 03 Transferencia, 04 Tarjeta
            $table->string('uso_cfdi', 10)->default('G03'); // G01, G03, etc.
            $table->decimal('subtotal', 14, 2);
            $table->decimal('descuento', 14, 2)->default(0);
            $table->decimal('iva_trasladado', 14, 2)->default(0);
            $table->decimal('iva_retenido', 14, 2)->default(0);
            $table->decimal('isr_retenido', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->string('concepto_principal');
            $table->boolean('es_deducible')->default(true);
            $table->unsignedTinyInteger('mes');
            $table->unsignedSmallInteger('anio');
            $table->enum('estado_sat', ['vigente', 'cancelado'])->default('vigente');
            $table->string('archivo_xml')->nullable();
            $table->string('archivo_pdf')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'mes', 'anio']);
            $table->index(['user_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comprobantes_fiscales');
    }
};
