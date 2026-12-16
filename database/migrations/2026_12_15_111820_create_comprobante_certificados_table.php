<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('comprobantes_certificados', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_solicitud_certificado')
                ->constrained('solicitudes_certificados')
                ->cascadeOnDelete();

            $table->string('archivo');
            $table->string('nombre_original')->nullable();

            $table->decimal('monto_declarado', 10, 2)->nullable();

            $table->string('estado', 30)->default('pendiente');

            $table->foreignId('revisado_por')
                ->nullable()
                ->constrained('personal', 'id_personal')
                ->nullOnDelete();

            $table->timestamp('fecha_revision')->nullable();
            $table->text('observacion_revision')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comprobantes_certificados');
    }
};
