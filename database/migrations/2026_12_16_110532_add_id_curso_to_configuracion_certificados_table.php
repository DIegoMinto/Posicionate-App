<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('configuracion_certificados', function (Blueprint $table) {
            $table->unsignedBigInteger('id_curso')->nullable();

            $table->foreign('id_curso')
                ->references('id_curso')
                ->on('curso')
                ->cascadeOnDelete();

            $table->unique('id_curso');
        });
    }

    public function down(): void
    {
        Schema::table('configuracion_certificados', function (Blueprint $table) {
            $table->dropForeign(['id_curso']);
            $table->dropUnique(['id_curso']);
            $table->dropColumn('id_curso');
        });
    }
};
