<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('rfc', 13);
            $table->string('legal_name');
            $table->string('postal_code', 5);
            $table->string('tax_regime_code', 10);
            $table->string('cfdi_use_code', 10)->default('G03');
            $table->string('billing_email');
            $table->boolean('is_default')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'is_default']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30)->default('pending_issue');
            $table->string('sat_uuid', 36)->nullable();
            $table->string('series', 20)->nullable();
            $table->string('folio', 20)->nullable();
            $table->string('rfc_snapshot', 13);
            $table->string('legal_name_snapshot');
            $table->string('postal_code_snapshot', 5);
            $table->string('tax_regime_snapshot', 10);
            $table->string('cfdi_use_snapshot', 10);
            $table->string('billing_email_snapshot');
            $table->decimal('subtotal_mxn', 10, 2);
            $table->decimal('iva_mxn', 10, 2);
            $table->decimal('total_mxn', 10, 2);
            $table->string('xml_path')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->unique('payment_id');
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('billing_profiles');
    }
};
