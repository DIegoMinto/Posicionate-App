<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('estudiante', function (Blueprint $table) {
            $table->string('correo_electronico', 150)->nullable()->change();
            $table->char('genero', 1)->nullable()->change();

            $table->unsignedBigInteger('id_institucion_egreso')->nullable()->change();
            $table->unsignedBigInteger('id_grado_academico')->nullable()->change();
            $table->unsignedBigInteger('id_profesion')->nullable()->change();
        });
    }

    public function down(): void
    {
        // No revertir automáticamente: podrían existir estudiantes
        // infantiles con estos campos en NULL.
    }
};