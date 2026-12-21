<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('curso_estudiante', function (Blueprint $table) {
            $table->string('nombre_responsable', 150)->nullable();
            $table->string('parentesco_responsable', 30)->nullable();
            $table->string('telefono_responsable', 30)->nullable();
            $table->string('correo_responsable', 150)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('curso_estudiante', function (Blueprint $table) {
            $table->dropColumn([
                'nombre_responsable',
                'parentesco_responsable',
                'telefono_responsable',
                'correo_responsable',
            ]);
        });
    }
};