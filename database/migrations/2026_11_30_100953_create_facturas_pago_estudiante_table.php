<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('facturas_pago_estudiante', function (Blueprint $table) {
            $table->id('id_factura_pago');
            $table->unsignedBigInteger('id_pagos_estudiante');
            $table->string('nombre_original')->nullable();
            $table->text('url_pdf');
            $table->string('public_id');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('id_pagos_estudiante')
                ->references('id_pagos_estudiante')
                ->on('pagos_estudiante')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facturas_pago_estudiante');
    }
};