<?php

namespace App\Services;

use App\Enums\EstadoCotizacionEnum;
use App\Models\Cotizacion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CotizacionService
{
    public function __construct(
        protected CostingService $costingService,
        protected EmpresaService $empresaService
    ) {}

    public function crearCotizacion(array $data): Cotizacion
    {
        return DB::transaction(function () use ($data) {
            $empresa = $this->empresaService->obtenerEmpresa();

            $cotizacion = Cotizacion::create([
                'cliente_id' => $data['cliente_id'],
                'user_id' => Auth::id(),
                'numero' => $this->generarNumero(),
                'fecha_emision' => now(),
                'fecha_vencimiento' => $data['fecha_vencimiento'] ?? null,
                'subtotal' => 0,
                'impuesto' => 0,
                'total' => 0,
                'estado' => EstadoCotizacionEnum::Emitida->value,
                'observacion' => $data['observacion'] ?? null,
            ]);

            $baseTotal = 0;
            $igvTotal = 0;
            $totalFinal = 0;

            foreach ($data['producto_id'] as $index => $productoId) {
                $cantidad = (int) $data['cantidad'][$index];
                $precioVenta = (float) $data['precio_venta'][$index];

                $costoUnitario = $this->costingService->obtenerCostoUnitarioActual(
                    (int) $productoId
                );

                $calculos = $this->costingService->calcularDetalleVenta(
                    $cantidad,
                    $precioVenta,
                    $costoUnitario,
                    (float) $empresa->porcentaje_impuesto
                );

                $cotizacion->productos()->attach($productoId, [
                    'cantidad' => $cantidad,
                    'precio_venta' => $precioVenta,
                    'subtotal_venta' => $calculos['subtotal_venta'],
                    'base_imponible' => $calculos['base_imponible'],
                    'igv' => $calculos['igv'],
                    'costo_unitario' => $calculos['costo_unitario'],
                    'costo_total' => $calculos['costo_total'],
                    'utilidad_estimada' => $calculos['utilidad_bruta'],
                    'margen_estimado' => $calculos['margen_porcentaje'],
                ]);

                $baseTotal += $calculos['base_imponible'];
                $igvTotal += $calculos['igv'];
                $totalFinal += $calculos['subtotal_venta'];
            }

            $cotizacion->update([
                'subtotal' => round($baseTotal, 2),
                'impuesto' => round($igvTotal, 2),
                'total' => round($totalFinal, 2),
            ]);

            return $cotizacion->refresh();
        });
    }

    private function generarNumero(): string
    {
        $prefijo = 'COT-' . now()->format('Ym');

        $ultimoNumero = Cotizacion::where('numero', 'like', $prefijo . '-%')
            ->orderByDesc('id')
            ->value('numero');

        if (!$ultimoNumero) {
            return $prefijo . '-000001';
        }

        $correlativo = (int) substr($ultimoNumero, -6);

        return $prefijo . '-' . str_pad((string) ($correlativo + 1), 6, '0', STR_PAD_LEFT);
    }
}