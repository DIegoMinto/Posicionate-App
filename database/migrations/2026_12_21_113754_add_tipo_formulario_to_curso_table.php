<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('curso', 'tipo_formulario')) {
            Schema::table('curso', function (Blueprint $table) {
                $table->string('tipo_formulario', 20)
                    ->default('adulto')
                    ->after('tipo');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('curso', 'tipo_formulario')) {
            Schema::table('curso', function (Blueprint $table) {
                $table->dropColumn('tipo_formulario');
            });
        }
    }
};