<?php

use App\Enums\EstadoCotizacionEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cotizaciones', function (Blueprint $table) {
            $table->id();

            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();

            $table->foreignId('venta_id')->nullable()->constrained('ventas')->nullOnDelete();

            $table->string('numero', 30)->unique();

            $table->dateTime('fecha_emision');
            $table->date('fecha_vencimiento')->nullable();

            // En el sistema el precio final incluye IGV.
            // subtotal = base imponible sin IGV.
            // impuesto = IGV incluido.
            // total = total final cotizado al cliente.
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('impuesto', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);

            $table->string('estado', 20)->default(EstadoCotizacionEnum::Emitida->value);

            $table->text('observacion')->nullable();

            $table->timestamps();

            $table->index(['fecha_emision', 'estado']);
            $table->index('cliente_id');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cotizaciones');
    }
};