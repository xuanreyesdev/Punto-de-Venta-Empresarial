<?php

namespace App\Services;

use App\DTOs\Caja\BalanceCajaFilterDTO;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BalanceCajaService
{
    private function baseQuery(BalanceCajaFilterDTO $filters): Builder
    {
        $query = DB::table('cajas as c')
            ->join('users as u', 'u.id', '=', 'c.user_id')
            ->whereBetween('c.fecha_hora_apertura', [
                $filters->desde(),
                $filters->hasta(),
            ])
            ->selectRaw("
                c.id,
                c.nombre,
                c.fecha_hora_apertura,
                c.fecha_hora_cierre,
                c.saldo_inicial,
                c.saldo_final,
                c.estado,
                u.name as usuario,
                c.efectivo_contado,
                c.tarjeta_reportada,
                c.diferencia_efectivo,
                c.diferencia_operativa as diferencia_operativa_registrada,
                c.observacion_cierre,
                c.cerrado_en,

                (
                    SELECT COALESCE(SUM(m.monto), 0)
                    FROM movimientos m
                    WHERE m.caja_id = c.id
                    AND m.tipo = 'VENTA'
                ) as total_ventas,

                (
                    SELECT COALESCE(SUM(m.monto), 0)
                    FROM movimientos m
                    WHERE m.caja_id = c.id
                    AND m.tipo = 'VENTA'
                    AND m.metodo_pago = 'EFECTIVO'
                ) as ventas_efectivo,

                (
                    SELECT COALESCE(SUM(m.monto), 0)
                    FROM movimientos m
                    WHERE m.caja_id = c.id
                    AND m.tipo = 'VENTA'
                    AND m.metodo_pago = 'TARJETA'
                ) as ventas_tarjeta,

                (
                    SELECT COALESCE(SUM(m.monto), 0)
                    FROM movimientos m
                    WHERE m.caja_id = c.id
                    AND m.tipo = 'RETIRO'
                ) as total_retiros,

                (
                    SELECT COALESCE(SUM(m.monto), 0)
                    FROM movimientos m
                    WHERE m.caja_id = c.id
                    AND m.tipo = 'RETIRO'
                    AND m.metodo_pago = 'EFECTIVO'
                ) as retiros_efectivo,

                (
                    SELECT COALESCE(SUM(m.monto), 0)
                    FROM movimientos m
                    WHERE m.caja_id = c.id
                    AND m.tipo = 'RETIRO'
                    AND m.metodo_pago = 'TARJETA'
                ) as retiros_tarjeta,

                (
                    SELECT COUNT(*)
                    FROM ventas v
                    WHERE v.caja_id = c.id
                ) as cantidad_ventas
            ");

        if ($filters->estado === 'ABIERTAS') {
            $query->where('c.estado', 1);
        }

        if ($filters->estado === 'CERRADAS') {
            $query->where('c.estado', 0);
        }

        if ($filters->userId) {
            $query->where('c.user_id', $filters->userId);
        }

        return $query->orderByDesc('c.fecha_hora_apertura');
    }

    private function transformarFila(object $row): object
    {
        $saldoInicial = round((float) $row->saldo_inicial, 2);
        $ventasEfectivo = round((float) $row->ventas_efectivo, 2);
        $ventasTarjeta = round((float) $row->ventas_tarjeta, 2);
        $totalVentas = round((float) $row->total_ventas, 2);

        $retirosEfectivo = round((float) $row->retiros_efectivo, 2);
        $retirosTarjeta = round((float) $row->retiros_tarjeta, 2);
        $totalRetiros = round((float) $row->total_retiros, 2);

        $saldoOperativoEsperado = round($saldoInicial + $totalVentas - $totalRetiros, 2);

        // Este es el efectivo físico esperado en caja.
        // Las ventas con tarjeta no aumentan el efectivo físico.
        $efectivoEsperado = round($saldoInicial + $ventasEfectivo - $retirosEfectivo, 2);

        $saldoFinal = $row->saldo_final !== null
            ? round((float) $row->saldo_final, 2)
            : null;

        $diferenciaOperativa = $saldoFinal !== null
            ? round($saldoFinal - $saldoOperativoEsperado, 2)
            : null;

        $row->saldo_inicial = $saldoInicial;
        $row->ventas_efectivo = $ventasEfectivo;
        $row->ventas_tarjeta = $ventasTarjeta;
        $row->total_ventas = $totalVentas;
        $row->retiros_efectivo = $retirosEfectivo;
        $row->retiros_tarjeta = $retirosTarjeta;
        $row->total_retiros = $totalRetiros;
        $row->saldo_operativo_esperado = $saldoOperativoEsperado;
        $row->efectivo_esperado = $efectivoEsperado;
        $row->saldo_final = $saldoFinal;
        $row->diferencia_operativa = $diferenciaOperativa;
        $row->estado_texto = (int) $row->estado === 1 ? 'Abierta' : 'Cerrada';


        $row->efectivo_contado = $row->efectivo_contado !== null
            ? round((float) $row->efectivo_contado, 2)
            : null;

        $row->tarjeta_reportada = $row->tarjeta_reportada !== null
            ? round((float) $row->tarjeta_reportada, 2)
            : null;

        $row->diferencia_efectivo = $row->diferencia_efectivo !== null
            ? round((float) $row->diferencia_efectivo, 2)
            : null;

        $row->diferencia_operativa_registrada = $row->diferencia_operativa_registrada !== null
            ? round((float) $row->diferencia_operativa_registrada, 2)
            : null;

            
        return $row;
    }

    public function obtenerCajasPaginadas(
        BalanceCajaFilterDTO $filters,
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->baseQuery($filters)
            ->paginate($perPage)
            ->through(fn ($row) => $this->transformarFila($row))
            ->withQueryString();
    }

    public function obtenerCajas(BalanceCajaFilterDTO $filters): Collection
    {
        return $this->baseQuery($filters)
            ->get()
            ->map(fn ($row) => $this->transformarFila($row));
    }

    public function obtenerResumen(BalanceCajaFilterDTO $filters): array
    {
        $cajas = $this->obtenerCajas($filters);

        $cajasCerradas = $cajas->where('estado', 0);

        return [
            'total_cajas' => $cajas->count(),
            'cajas_abiertas' => $cajas->where('estado', 1)->count(),
            'cajas_cerradas' => $cajasCerradas->count(),

            'saldo_inicial' => round($cajas->sum('saldo_inicial'), 2),
            'ventas_efectivo' => round($cajas->sum('ventas_efectivo'), 2),
            'ventas_tarjeta' => round($cajas->sum('ventas_tarjeta'), 2),
            'total_ventas' => round($cajas->sum('total_ventas'), 2),

            'retiros_efectivo' => round($cajas->sum('retiros_efectivo'), 2),
            'retiros_tarjeta' => round($cajas->sum('retiros_tarjeta'), 2),
            'total_retiros' => round($cajas->sum('total_retiros'), 2),

            'saldo_operativo_esperado' => round($cajas->sum('saldo_operativo_esperado'), 2),
            'efectivo_esperado' => round($cajas->sum('efectivo_esperado'), 2),

            'saldo_final_registrado' => round($cajasCerradas->sum('saldo_final'), 2),
            'diferencia_operativa' => round($cajasCerradas->sum('diferencia_operativa'), 2),

            'cantidad_ventas' => (int) $cajas->sum('cantidad_ventas'),
        ];
    }

    public function obtenerDiagnostico(BalanceCajaFilterDTO $filters): array
    {
        $resumen = $this->obtenerResumen($filters);
        $mensajes = [];

        if ($resumen['total_cajas'] === 0) {
            return [[
                'tipo' => 'secondary',
                'titulo' => 'Sin cajas en el periodo',
                'mensaje' => 'No hay cajas aperturadas dentro del rango seleccionado.',
            ]];
        }

        if ($resumen['cajas_abiertas'] > 0) {
            $mensajes[] = [
                'tipo' => 'info',
                'titulo' => 'Cajas abiertas',
                'mensaje' => 'Existen ' . $resumen['cajas_abiertas'] . ' caja(s) abiertas. El balance final puede variar hasta el cierre.',
            ];
        }

        if (abs($resumen['diferencia_operativa']) > 0.01) {
            $mensajes[] = [
                'tipo' => 'warning',
                'titulo' => 'Diferencia detectada',
                'mensaje' => 'Hay una diferencia operativa acumulada de S/ ' . number_format($resumen['diferencia_operativa'], 2) . ' en cajas cerradas.',
            ];
        }

        if ($resumen['ventas_tarjeta'] > 0) {
            $mensajes[] = [
                'tipo' => 'primary',
                'titulo' => 'Separación de medios de pago',
                'mensaje' => 'Las ventas con tarjeta suman S/ ' . number_format($resumen['ventas_tarjeta'], 2) . '. Este importe no debe confundirse con efectivo físico en caja.',
            ];
        }

        if (empty($mensajes)) {
            $mensajes[] = [
                'tipo' => 'success',
                'titulo' => 'Balance saludable',
                'mensaje' => 'No se detectaron diferencias operativas relevantes en el periodo.',
            ];
        }

        return $mensajes;
    }
}