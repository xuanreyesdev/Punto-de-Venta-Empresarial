<?php

namespace App\Services;

use App\Models\Kardex;
use RuntimeException;

class CostingService
{
    /**
     * Obtiene el costo unitario vigente del producto.
     *
     * Versión actual:
     * - Usa el último costo unitario registrado en Kardex.
     *
     * Versión futura:
     * - Aquí podremos cambiar a promedio ponderado, FIFO o LIFO
     *   sin tocar controladores ni vistas.
     */
    public function obtenerCostoUnitarioActual(int $productoId): float
    {
        $ultimoRegistro = Kardex::where('producto_id', $productoId)
            ->latest('id')
            ->first();

        if (!$ultimoRegistro) {
            throw new RuntimeException(
                "El producto ID {$productoId} no tiene registros de Kardex para determinar su costo."
            );
        }

        return round((float) $ultimoRegistro->costo_unitario, 2);
    }

    /**
     * Calcula los importes económicos del detalle de venta.
     */
    public function calcularDetalleVenta(
        int $cantidad,
        float $precioVenta,
        float $costoUnitario,
        float $porcentajeImpuesto = 18
    ): array {
        // Total de línea cobrado al cliente, con IGV incluido.
        $subtotalVenta = round($cantidad * $precioVenta, 2);

        // Descomposición del precio final.
        $baseImponible = round($subtotalVenta / (1 + ($porcentajeImpuesto / 100)), 2);
        $igv = round($subtotalVenta - $baseImponible, 2);

        // Costos.
        $costoTotal = round($cantidad * $costoUnitario, 2);

        // Utilidad real del negocio, sin inflar con IGV.
        $utilidadBruta = round($baseImponible - $costoTotal, 2);

        $margenPorcentaje = $baseImponible > 0
            ? round(($utilidadBruta / $baseImponible) * 100, 2)
            : 0;

        return [
            'subtotal_venta' => $subtotalVenta,
            'base_imponible' => $baseImponible,
            'igv' => $igv,
            'costo_unitario' => round($costoUnitario, 2),
            'costo_total' => $costoTotal,
            'utilidad_bruta' => $utilidadBruta,
            'margen_porcentaje' => $margenPorcentaje,
        ];
    }
}