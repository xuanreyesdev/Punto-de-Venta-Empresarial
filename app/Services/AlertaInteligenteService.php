<?php

namespace App\Services;

use App\DTOs\Alerta\AlertaFilterDTO;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AlertaInteligenteService
{
    public function obtenerAlertas(AlertaFilterDTO $filters): Collection
    {
        $alertas = collect()
            ->merge($this->alertasStock())
            ->merge($this->alertasVencimientos())
            ->merge($this->alertasProductosSinPrecio())
            ->merge($this->alertasProductosSinCosto())
            ->merge($this->alertasCajasAbiertas())
            ->merge($this->alertasDiferenciasCaja($filters))
            ->merge($this->alertasVentasConPerdida($filters))
            ->merge($this->alertasMargenBajo($filters));

        if ($filters->nivel !== 'TODAS') {
            $alertas = $alertas->where('nivel', $filters->nivel);
        }

        if ($filters->modulo !== 'TODOS') {
            $alertas = $alertas->where('modulo', $filters->modulo);
        }

        return $alertas
            ->sortBy([
                fn ($a, $b) => $a['prioridad'] <=> $b['prioridad'],
                fn ($a, $b) => strcmp($a['modulo'], $b['modulo']),
            ])
            ->values();
    }

    public function obtenerResumen(AlertaFilterDTO $filters): array
    {
        $alertas = $this->obtenerAlertas($filters);

        return [
            'total' => $alertas->count(),
            'criticas' => $alertas->where('nivel', 'CRITICA')->count(),
            'advertencias' => $alertas->where('nivel', 'ADVERTENCIA')->count(),
            'informativas' => $alertas->where('nivel', 'INFORMATIVA')->count(),

            'inventario' => $alertas->where('modulo', 'Inventario')->count(),
            'productos' => $alertas->where('modulo', 'Productos')->count(),
            'caja' => $alertas->where('modulo', 'Caja')->count(),
            'utilidades' => $alertas->where('modulo', 'Utilidades')->count(),
        ];
    }

    public function obtenerDiagnostico(AlertaFilterDTO $filters): array
    {
        $resumen = $this->obtenerResumen($filters);

        if ($resumen['total'] === 0) {
            return [[
                'tipo' => 'success',
                'titulo' => 'Operación saludable',
                'mensaje' => 'No se detectaron alertas relevantes con los filtros actuales.',
            ]];
        }

        $mensajes = [];

        if ($resumen['criticas'] > 0) {
            $mensajes[] = [
                'tipo' => 'danger',
                'titulo' => 'Atención crítica',
                'mensaje' => 'Existen ' . $resumen['criticas'] . ' alerta(s) crítica(s). Deben revisarse antes de continuar la operación normal.',
            ];
        }

        if ($resumen['inventario'] > 0) {
            $mensajes[] = [
                'tipo' => 'warning',
                'titulo' => 'Riesgo de inventario',
                'mensaje' => 'Hay ' . $resumen['inventario'] . ' alerta(s) relacionadas con stock, vencimiento o disponibilidad.',
            ];
        }

        if ($resumen['caja'] > 0) {
            $mensajes[] = [
                'tipo' => 'info',
                'titulo' => 'Control de caja',
                'mensaje' => 'Hay ' . $resumen['caja'] . ' alerta(s) relacionadas con apertura, cierre o diferencias de arqueo.',
            ];
        }

        if ($resumen['utilidades'] > 0) {
            $mensajes[] = [
                'tipo' => 'warning',
                'titulo' => 'Rentabilidad bajo observación',
                'mensaje' => 'Hay ' . $resumen['utilidades'] . ' alerta(s) relacionadas con márgenes, pérdidas o utilidad.',
            ];
        }

        return $mensajes;
    }

    private function alertasStock(): Collection
    {
        return DB::table('inventario as i')
            ->join('productos as p', 'p.id', '=', 'i.producto_id')
            ->where('p.estado', 1)
            ->whereColumn('i.cantidad', '<=', 'i.cantidad_minima')
            ->select(
                'p.id',
                'p.codigo',
                'p.nombre',
                'i.cantidad',
                'i.cantidad_minima'
            )
            ->get()
            ->map(function ($item) {
                $agotado = (float) $item->cantidad <= 0;

                return $this->crearAlerta(
                    nivel: $agotado ? 'CRITICA' : 'ADVERTENCIA',
                    modulo: 'Inventario',
                    titulo: $agotado ? 'Producto agotado' : 'Stock bajo',
                    mensaje: $agotado
                        ? "El producto {$item->nombre} está agotado."
                        : "El producto {$item->nombre} tiene stock {$item->cantidad}, igual o menor al mínimo {$item->cantidad_minima}.",
                    referencia: $item->codigo,
                    recomendacion: $agotado
                        ? 'Registrar compra o reposición urgente.'
                        : 'Programar reposición antes de quedarse sin stock.',
                    url: null
                );
            });
    }

    private function alertasVencimientos(): Collection
    {
        return DB::table('inventario as i')
            ->join('productos as p', 'p.id', '=', 'i.producto_id')
            ->where('p.estado', 1)
            ->where('i.cantidad', '>', 0)
            ->whereNotNull('i.fecha_vencimiento')
            ->whereDate('i.fecha_vencimiento', '<=', now()->addDays(30)->toDateString())
            ->select(
                'p.codigo',
                'p.nombre',
                'i.cantidad',
                'i.fecha_vencimiento'
            )
            ->get()
            ->map(function ($item) {
                $dias = now()->startOfDay()->diffInDays(
                    \Carbon\Carbon::parse($item->fecha_vencimiento)->startOfDay(),
                    false
                );

                $vencido = $dias < 0;
                $critico = $dias <= 7;

                return $this->crearAlerta(
                    nivel: ($vencido || $critico) ? 'CRITICA' : 'ADVERTENCIA',
                    modulo: 'Inventario',
                    titulo: $vencido ? 'Producto vencido' : 'Producto próximo a vencer',
                    mensaje: $vencido
                        ? "El producto {$item->nombre} venció el {$item->fecha_vencimiento}."
                        : "El producto {$item->nombre} vence en {$dias} día(s). Stock actual: {$item->cantidad}.",
                    referencia: $item->codigo,
                    recomendacion: $vencido
                        ? 'Retirar de venta o revisar política sanitaria/comercial.'
                        : 'Priorizar venta, promoción o rotación del producto.',
                    url: null
                );
            });
    }

    private function alertasProductosSinPrecio(): Collection
    {
        return DB::table('productos')
            ->where('estado', 1)
            ->where(function ($query) {
                $query->whereNull('precio')
                    ->orWhere('precio', '<=', 0);
            })
            ->select('codigo', 'nombre')
            ->get()
            ->map(function ($item) {
                return $this->crearAlerta(
                    nivel: 'CRITICA',
                    modulo: 'Productos',
                    titulo: 'Producto sin precio de venta',
                    mensaje: "El producto {$item->nombre} no tiene precio de venta válido.",
                    referencia: $item->codigo,
                    recomendacion: 'Editar el producto y registrar un precio de venta manual.',
                    url: null
                );
            });
    }

    private function alertasProductosSinCosto(): Collection
    {
        return DB::table('productos as p')
            ->where('p.estado', 1)
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('kardex as k')
                    ->whereColumn('k.producto_id', 'p.id')
                    ->where('k.costo_unitario', '>', 0);
            })
            ->select('p.codigo', 'p.nombre')
            ->get()
            ->map(function ($item) {
                return $this->crearAlerta(
                    nivel: 'ADVERTENCIA',
                    modulo: 'Productos',
                    titulo: 'Producto sin costo histórico',
                    mensaje: "El producto {$item->nombre} no tiene costo unitario registrado en Kardex.",
                    referencia: $item->codigo,
                    recomendacion: 'Registrar inventario inicial o una compra para establecer costo.',
                    url: null
                );
            });
    }

    private function alertasCajasAbiertas(): Collection
    {
        return DB::table('cajas as c')
            ->join('users as u', 'u.id', '=', 'c.user_id')
            ->where('c.estado', 1)
            ->select(
                'c.id',
                'c.nombre',
                'c.fecha_hora_apertura',
                'u.name as usuario'
            )
            ->get()
            ->filter(function ($item) {
                return now()->diffInHours(\Carbon\Carbon::parse($item->fecha_hora_apertura)) >= 8;
            })
            ->map(function ($item) {
                $horas = now()->diffInHours(\Carbon\Carbon::parse($item->fecha_hora_apertura));
                $critica = $horas >= 24;

                return $this->crearAlerta(
                    nivel: $critica ? 'CRITICA' : 'ADVERTENCIA',
                    modulo: 'Caja',
                    titulo: 'Caja abierta por tiempo prolongado',
                    mensaje: "La caja {$item->nombre} de {$item->usuario} lleva {$horas} hora(s) abierta.",
                    referencia: 'Caja #' . $item->id,
                    recomendacion: 'Revisar si corresponde realizar arqueo y cierre de caja.',
                    url: route('cajas.arqueo', $item->id)
                );
            });
    }

    private function alertasDiferenciasCaja(AlertaFilterDTO $filters): Collection
    {
        return DB::table('cajas as c')
            ->join('users as u', 'u.id', '=', 'c.user_id')
            ->where('c.estado', 0)
            ->whereBetween('c.fecha_hora_cierre', [
                $filters->desde(),
                $filters->hasta(),
            ])
            ->whereNotNull('c.diferencia_efectivo')
            ->whereRaw('ABS(c.diferencia_efectivo) > 0.01')
            ->select(
                'c.id',
                'c.nombre',
                'c.diferencia_efectivo',
                'c.fecha_hora_cierre',
                'u.name as usuario'
            )
            ->get()
            ->map(function ($item) {
                $diferencia = round((float) $item->diferencia_efectivo, 2);
                $esFaltante = $diferencia < 0;

                return $this->crearAlerta(
                    nivel: $esFaltante ? 'CRITICA' : 'ADVERTENCIA',
                    modulo: 'Caja',
                    titulo: $esFaltante ? 'Faltante de caja' : 'Sobrante de caja',
                    mensaje: $esFaltante
                        ? "La caja {$item->nombre} cerró con faltante de S/ " . number_format(abs($diferencia), 2) . "."
                        : "La caja {$item->nombre} cerró con sobrante de S/ " . number_format($diferencia, 2) . ".",
                    referencia: 'Caja #' . $item->id,
                    recomendacion: 'Revisar arqueo, movimientos y observación de cierre.',
                    url: route('cajas.arqueo', $item->id)
                );
            });
    }

    private function alertasVentasConPerdida(AlertaFilterDTO $filters): Collection
    {
        return DB::table('producto_venta as pv')
            ->join('ventas as v', 'v.id', '=', 'pv.venta_id')
            ->join('productos as p', 'p.id', '=', 'pv.producto_id')
            ->whereBetween('v.fecha_hora', [
                $filters->desde(),
                $filters->hasta(),
            ])
            ->where('pv.utilidad_bruta', '<', 0)
            ->select(
                'p.codigo',
                'p.nombre',
                'pv.utilidad_bruta',
                'pv.margen_porcentaje',
                'v.id as venta_id',
                'v.fecha_hora'
            )
            ->limit(20)
            ->get()
            ->map(function ($item) {
                return $this->crearAlerta(
                    nivel: 'CRITICA',
                    modulo: 'Utilidades',
                    titulo: 'Venta con pérdida',
                    mensaje: "El producto {$item->nombre} generó utilidad negativa de S/ " . number_format((float) $item->utilidad_bruta, 2) . ".",
                    referencia: 'Venta #' . $item->venta_id,
                    recomendacion: 'Revisar precio de venta, costo histórico o descuento aplicado.',
                    url: route('utilidades.index')
                );
            });
    }

    private function alertasMargenBajo(AlertaFilterDTO $filters): Collection
    {
        return DB::table('producto_venta as pv')
            ->join('ventas as v', 'v.id', '=', 'pv.venta_id')
            ->join('productos as p', 'p.id', '=', 'pv.producto_id')
            ->whereBetween('v.fecha_hora', [
                $filters->desde(),
                $filters->hasta(),
            ])
            ->selectRaw('
                p.codigo,
                p.nombre,
                SUM(pv.base_imponible) as base_imponible,
                SUM(pv.utilidad_bruta) as utilidad_bruta,
                CASE
                    WHEN SUM(pv.base_imponible) > 0
                    THEN ROUND((SUM(pv.utilidad_bruta) / SUM(pv.base_imponible)) * 100, 2)
                    ELSE 0
                END as margen_porcentaje
            ')
            ->groupBy('p.id', 'p.codigo', 'p.nombre')
            ->havingRaw('SUM(pv.base_imponible) > 0')
            ->havingRaw('margen_porcentaje < 10')
            ->limit(20)
            ->get()
            ->map(function ($item) {
                return $this->crearAlerta(
                    nivel: 'ADVERTENCIA',
                    modulo: 'Utilidades',
                    titulo: 'Producto con margen bajo',
                    mensaje: "El producto {$item->nombre} tiene margen bruto de {$item->margen_porcentaje}%.",
                    referencia: $item->codigo,
                    recomendacion: 'Evaluar precio de venta, costo de compra o estrategia comercial.',
                    url: route('utilidades.index')
                );
            });
    }

    private function crearAlerta(
        string $nivel,
        string $modulo,
        string $titulo,
        string $mensaje,
        string $referencia,
        string $recomendacion,
        ?string $url = null
    ): array {
        return [
            'nivel' => $nivel,
            'modulo' => $modulo,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'referencia' => $referencia,
            'recomendacion' => $recomendacion,
            'url' => $url,
            'prioridad' => match ($nivel) {
                'CRITICA' => 1,
                'ADVERTENCIA' => 2,
                'INFORMATIVA' => 3,
                default => 4,
            },
            'badge' => match ($nivel) {
                'CRITICA' => 'danger',
                'ADVERTENCIA' => 'warning',
                'INFORMATIVA' => 'info',
                default => 'secondary',
            },
        ];
    }
}