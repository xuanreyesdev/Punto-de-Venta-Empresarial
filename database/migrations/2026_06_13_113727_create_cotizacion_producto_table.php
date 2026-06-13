<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cotizacion_producto', function (Blueprint $table) {
            $table->id();

            $table->foreignId('cotizacion_id')->constrained('cotizaciones')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();

            $table->unsignedInteger('cantidad');

            // Precio final unitario con IGV incluido.
            $table->decimal('precio_venta', 12, 2);

            // Total final de la línea con IGV incluido.
            $table->decimal('subtotal_venta', 12, 2);

            // Desglose tributario incluido.
            $table->decimal('base_imponible', 12, 2);
            $table->decimal('igv', 12, 2);

            // Rentabilidad estimada.
            $table->decimal('costo_unitario', 12, 2)->default(0);
            $table->decimal('costo_total', 12, 2)->default(0);
            $table->decimal('utilidad_estimada', 12, 2)->default(0);
            $table->decimal('margen_estimado', 8, 2)->default(0);

            $table->timestamps();

            $table->index('cotizacion_id');
            $table->index('producto_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cotizacion_producto');
    }
};