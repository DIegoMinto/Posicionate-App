<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('configuracion_certificados', function (Blueprint $table) {
            $table->id();

            // Precio del certificado físico en bolivianos.
            $table->decimal('precio_fisico', 10, 2)->default(50.00);

            // Imagen del QR de pago.
            $table->string('qr_pago')->nullable();

            // WhatsApp general de atención.
            $table->string('whatsapp_contacto', 30)->nullable();

            // Instrucciones para el estudiante.
            $table->text('instrucciones_pago')->nullable();
            $table->text('instrucciones_envio')->nullable();

            $table->boolean('activo')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracion_certificados');
    }
};
