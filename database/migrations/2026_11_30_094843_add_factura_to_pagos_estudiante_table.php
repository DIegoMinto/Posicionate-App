<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pagos_estudiante', function (Blueprint $table) {
            $table->boolean('factura')->default(false)->after('numero_recibo');
        });
    }

    public function down(): void
    {
        Schema::table('pagos_estudiante', function (Blueprint $table) {
            $table->dropColumn('factura');
        });
    }
};