<?php

namespace App\Listeners;

use App\Enums\TipoTransaccionEnum;
use App\Events\CreateVentaDetalleEvent;
use App\Models\Kardex;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class CreateRegistroVentaCardexListener
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(CreateVentaDetalleEvent $event): void
    {
        try {
            $detalleVenta = DB::table('producto_venta')
                ->where('venta_id', $event->venta->id)
                ->where('producto_id', $event->producto_id)
                ->latest('id')
                ->first();

            if (!$detalleVenta) {
                Log::warning('No se encontró detalle de venta para registrar Kardex', [
                    'venta_id' => $event->venta->id,
                    'producto_id' => $event->producto_id,
                ]);
                return;
            }

            $kardex = new Kardex();

            $kardex->crearRegistro(
                [
                    'venta_id' => $event->venta->id,
                    'producto_id' => $event->producto_id,
                    'cantidad' => $event->cantidad,
                    'costo_unitario' => $detalleVenta->costo_unitario,
                ],
                TipoTransaccionEnum::Venta
            );
        } catch (Throwable $e) {
            Log::error('Error en CreateRegistroVentaCardexListener', [
                'error' => $e->getMessage(),
                'venta_id' => $event->venta->id,
                'producto_id' => $event->producto_id,
            ]);
        }
    }
}