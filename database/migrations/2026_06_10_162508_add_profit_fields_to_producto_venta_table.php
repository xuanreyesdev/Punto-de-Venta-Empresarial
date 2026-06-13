<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('producto_venta', function (Blueprint $table) {
            $table->decimal('subtotal_venta', 12, 2)->default(0)->after('precio_venta');
            $table->decimal('costo_unitario', 12, 2)->default(0)->after('subtotal_venta');
            $table->decimal('costo_total', 12, 2)->default(0)->after('costo_unitario');
            $table->decimal('utilidad_bruta', 12, 2)->default(0)->after('costo_total');
            $table->decimal('margen_porcentaje', 8, 2)->default(0)->after('utilidad_bruta');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('producto_venta', function (Blueprint $table) {
            $table->dropColumn([
                'subtotal_venta',
                'costo_unitario',
                'costo_total',
                'utilidad_bruta',
                'margen_porcentaje',
            ]);
        });
    }
};