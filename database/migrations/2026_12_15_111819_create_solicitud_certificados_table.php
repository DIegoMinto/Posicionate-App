<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('solicitudes_certificados', function (Blueprint $table) {
            $table->id();

            // Inscripción a la que pertenece la solicitud.
            $table->foreignId('id_curso_estudiante')
                ->constrained('curso_estudiante', 'id')
                ->cascadeOnDelete();

            // digital o fisico.
            $table->string('tipo_certificado', 20);

            // Datos para certificado digital.
            $table->string('correo_destino')->nullable();

            // Datos para certificado físico.
            $table->string('nombre_destinatario')->nullable();
            $table->string('departamento')->nullable();
            $table->string('ciudad')->nullable();
            $table->text('direccion_entrega')->nullable();
            $table->string('telefono_contacto', 30)->nullable();

            // Seguimiento de la solicitud.
            $table->string('estado', 40)->default('solicitado');

            // Datos de envío físico.
            $table->string('empresa_envio')->nullable();
            $table->string('numero_guia')->nullable();
            $table->timestamp('fecha_envio')->nullable();

            // Observaciones administrativas.
            $table->text('observaciones')->nullable();

            $table->timestamps();

            $table->index(['tipo_certificado', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_certificados');
    }
};
