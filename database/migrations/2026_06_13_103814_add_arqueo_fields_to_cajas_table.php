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
        Schema::table('cajas', function (Blueprint $table) {
            $table->decimal('efectivo_esperado', 12, 2)->nullable()->after('saldo_final');
            $table->decimal('efectivo_contado', 12, 2)->nullable()->after('efectivo_esperado');
            $table->decimal('tarjeta_reportada', 12, 2)->nullable()->after('efectivo_contado');
            $table->decimal('saldo_operativo_esperado', 12, 2)->nullable()->after('tarjeta_reportada');
            $table->decimal('diferencia_efectivo', 12, 2)->nullable()->after('saldo_operativo_esperado');
            $table->decimal('diferencia_operativa', 12, 2)->nullable()->after('diferencia_efectivo');
            $table->text('observacion_cierre')->nullable()->after('diferencia_operativa');
            $table->foreignId('cerrado_por')->nullable()->after('observacion_cierre')->constrained('users')->nullOnDelete();
            $table->timestamp('cerrado_en')->nullable()->after('cerrado_por');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cajas', function (Blueprint $table) {
            $table->dropForeign(['cerrado_por']);

            $table->dropColumn([
                'efectivo_esperado',
                'efectivo_contado',
                'tarjeta_reportada',
                'saldo_operativo_esperado',
                'diferencia_efectivo',
                'diferencia_operativa',
                'observacion_cierre',
                'cerrado_por',
                'cerrado_en',
            ]);
        });
    }
};