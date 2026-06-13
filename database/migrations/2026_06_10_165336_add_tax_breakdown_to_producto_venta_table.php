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
            $table->decimal('base_imponible', 12, 2)->default(0)->after('subtotal_venta');
            $table->decimal('igv', 12, 2)->default(0)->after('base_imponible');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('producto_venta', function (Blueprint $table) {
            $table->dropColumn([
                'base_imponible',
                'igv',
            ]);
        });
    }
};