<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documentos_fiscales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tipo', 50);
            $table->string('folio', 50)->unique();
            $table->unsignedInteger('version')->default(1);
            $table->string('sentido', 30)->default('vigente');
            $table->string('archivo_path');
            $table->string('archivo_nombre');
            $table->unsignedInteger('tamano_bytes')->default(0);
            $table->string('hash_sha256', 64);
            $table->boolean('firmado_con_fiel')->default(false);
            $table->text('cadena_original');
            $table->text('sello_digital');
            $table->json('datos_snapshot');
            $table->dateTime('solicitado_at');
            $table->timestamps();

            $table->unique(['user_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos_fiscales');
    }
};
