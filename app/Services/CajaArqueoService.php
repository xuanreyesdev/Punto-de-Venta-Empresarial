<?php

namespace App\Services;

use App\Models\Caja;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CajaArqueoService
{
    public function calcularResumen(Caja $caja): array
    {
        $movimientos = DB::table('movimientos')
            ->where('caja_id', $caja->id);

        $ventasEfectivo = (clone $movimientos)
            ->where('tipo', 'VENTA')
            ->where('metodo_pago', 'EFECTIVO')
            ->sum('monto');

        $ventasTarjeta = (clone $movimientos)
            ->where('tipo', 'VENTA')
            ->where('metodo_pago', 'TARJETA')
            ->sum('monto');

        $retirosEfectivo = (clone $movimientos)
            ->where('tipo', 'RETIRO')
            ->where('metodo_pago', 'EFECTIVO')
            ->sum('monto');

        $retirosTarjeta = (clone $movimientos)
            ->where('tipo', 'RETIRO')
            ->where('metodo_pago', 'TARJETA')
            ->sum('monto');

        $saldoInicial = round((float) $caja->saldo_inicial, 2);
        $ventasEfectivo = round((float) $ventasEfectivo, 2);
        $ventasTarjeta = round((float) $ventasTarjeta, 2);
        $retirosEfectivo = round((float) $retirosEfectivo, 2);
        $retirosTarjeta = round((float) $retirosTarjeta, 2);

        $totalVentas = round($ventasEfectivo + $ventasTarjeta, 2);
        $totalRetiros = round($retirosEfectivo + $retirosTarjeta, 2);

        $saldoOperativoEsperado = round($saldoInicial + $totalVentas - $totalRetiros, 2);
        $efectivoEsperado = round($saldoInicial + $ventasEfectivo - $retirosEfectivo, 2);

        return [
            'saldo_inicial' => $saldoInicial,
            'ventas_efectivo' => $ventasEfectivo,
            'ventas_tarjeta' => $ventasTarjeta,
            'total_ventas' => $totalVentas,
            'retiros_efectivo' => $retirosEfectivo,
            'retiros_tarjeta' => $retirosTarjeta,
            'total_retiros' => $totalRetiros,
            'saldo_operativo_esperado' => $saldoOperativoEsperado,
            'efectivo_esperado' => $efectivoEsperado,
        ];
    }

    public function cerrarConArqueo(Caja $caja, array $data): Caja
    {
        if ((int) $caja->estado !== 1) {
            throw new RuntimeException('La caja ya se encuentra cerrada.');
        }

        $resumen = $this->calcularResumen($caja);

        $efectivoContado = round((float) $data['efectivo_contado'], 2);
        $tarjetaReportada = array_key_exists('tarjeta_reportada', $data) && $data['tarjeta_reportada'] !== null
            ? round((float) $data['tarjeta_reportada'], 2)
            : $resumen['ventas_tarjeta'];

        $diferenciaEfectivo = round($efectivoContado - $resumen['efectivo_esperado'], 2);

        $diferenciaOperativa = round(
            ($efectivoContado + $tarjetaReportada) - $resumen['saldo_operativo_esperado'],
            2
        );

        $caja->update([
            'estado' => 0,
            'efectivo_esperado' => $resumen['efectivo_esperado'],
            'efectivo_contado' => $efectivoContado,
            'tarjeta_reportada' => $tarjetaReportada,
            'saldo_operativo_esperado' => $resumen['saldo_operativo_esperado'],
            'diferencia_efectivo' => $diferenciaEfectivo,
            'diferencia_operativa' => $diferenciaOperativa,
            'observacion_cierre' => $data['observacion_cierre'] ?? null,
            'cerrado_por' => Auth::id(),
            'cerrado_en' => now(),
        ]);

        return $caja->refresh();
    }
}