<?php

namespace App\Services;

use App\DTOs\Utilidad\UtilidadFilterDTO;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UtilidadService
{
    private function baseQuery(UtilidadFilterDTO $filters): Builder
    {
        return DB::table('producto_venta as pv')
            ->join('ventas as v', 'v.id', '=', 'pv.venta_id')
            ->join('productos as p', 'p.id', '=', 'pv.producto_id')
            ->whereBetween('v.fecha_hora', [
                $filters->desde(),
                $filters->hasta(),
            ]);
    }

    public function obtenerResumen(UtilidadFilterDTO $filters): array
    {
        $row = $this->baseQuery($filters)
            ->selectRaw('
                COALESCE(SUM(pv.subtotal_venta), 0) as venta_total,
                COALESCE(SUM(pv.base_imponible), 0) as base_imponible,
                COALESCE(SUM(pv.igv), 0) as igv,
                COALESCE(SUM(pv.costo_total), 0) as costo_total,
                COALESCE(SUM(pv.utilidad_bruta), 0) as utilidad_bruta,
                COALESCE(SUM(pv.cantidad), 0) as cantidad_vendida,
                COUNT(DISTINCT pv.venta_id) as total_ventas
            ')
            ->first();

        $ventaTotal = round((float) $row->venta_total, 2);
        $baseImponible = round((float) $row->base_imponible, 2);
        $costoTotal = round((float) $row->costo_total, 2);
        $utilidadBruta = round((float) $row->utilidad_bruta, 2);

        return [
            'venta_total' => $ventaTotal,
            'base_imponible' => $baseImponible,
            'igv' => round((float) $row->igv, 2),
            'costo_total' => $costoTotal,
            'utilidad_bruta' => $utilidadBruta,
            'cantidad_vendida' => (int) $row->cantidad_vendida,
            'total_ventas' => (int) $row->total_ventas,
            'margen_porcentaje' => $baseImponible > 0
                ? round(($utilidadBruta / $baseImponible) * 100, 2)
                : 0,
        ];
    }

    public function utilidadPorProducto(UtilidadFilterDTO $filters): Collection
    {
        return $this->baseQuery($filters)
            ->selectRaw('
                p.id,
                p.codigo,
                p.nombre,
                SUM(pv.cantidad) as cantidad_vendida,
                SUM(pv.subtotal_venta) as venta_total,
                SUM(pv.base_imponible) as base_imponible,
                SUM(pv.igv) as igv,
                SUM(pv.costo_total) as costo_total,
                SUM(pv.utilidad_bruta) as utilidad_bruta,
                CASE
                    WHEN SUM(pv.base_imponible) > 0
                    THEN ROUND((SUM(pv.utilidad_bruta) / SUM(pv.base_imponible)) * 100, 2)
                    ELSE 0
                END as margen_porcentaje
            ')
            ->groupBy('p.id', 'p.codigo', 'p.nombre')
            ->orderByDesc('utilidad_bruta')
            ->get();
    }

    public function utilidadPorCategoria(UtilidadFilterDTO $filters): Collection
    {
        return $this->baseQuery($filters)
            ->leftJoin('categorias as c', 'c.id', '=', 'p.categoria_id')
            ->leftJoin('caracteristicas as cc', 'cc.id', '=', 'c.caracteristica_id')
            ->selectRaw("
                COALESCE(cc.nombre, 'Sin categoría') as categoria,
                SUM(pv.cantidad) as cantidad_vendida,
                SUM(pv.subtotal_venta) as venta_total,
                SUM(pv.base_imponible) as base_imponible,
                SUM(pv.costo_total) as costo_total,
                SUM(pv.utilidad_bruta) as utilidad_bruta,
                CASE
                    WHEN SUM(pv.base_imponible) > 0
                    THEN ROUND((SUM(pv.utilidad_bruta) / SUM(pv.base_imponible)) * 100, 2)
                    ELSE 0
                END as margen_porcentaje
            ")
            ->groupBy('c.id', 'cc.nombre')
            ->orderByDesc('utilidad_bruta')
            ->get();
    }

    public function utilidadPorMarca(UtilidadFilterDTO $filters): Collection
    {
        return $this->baseQuery($filters)
            ->leftJoin('marcas as m', 'm.id', '=', 'p.marca_id')
            ->leftJoin('caracteristicas as cm', 'cm.id', '=', 'm.caracteristica_id')
            ->selectRaw("
                COALESCE(cm.nombre, 'Sin marca') as marca,
                SUM(pv.cantidad) as cantidad_vendida,
                SUM(pv.subtotal_venta) as venta_total,
                SUM(pv.base_imponible) as base_imponible,
                SUM(pv.costo_total) as costo_total,
                SUM(pv.utilidad_bruta) as utilidad_bruta,
                CASE
                    WHEN SUM(pv.base_imponible) > 0
                    THEN ROUND((SUM(pv.utilidad_bruta) / SUM(pv.base_imponible)) * 100, 2)
                    ELSE 0
                END as margen_porcentaje
            ")
            ->groupBy('m.id', 'cm.nombre')
            ->orderByDesc('utilidad_bruta')
            ->get();
    }

    public function utilidadPorCliente(UtilidadFilterDTO $filters): Collection
    {
        return DB::table('producto_venta as pv')
            ->join('ventas as v', 'v.id', '=', 'pv.venta_id')
            ->join('clientes as c', 'c.id', '=', 'v.cliente_id')
            ->join('personas as pe', 'pe.id', '=', 'c.persona_id')
            ->whereBetween('v.fecha_hora', [
                $filters->desde(),
                $filters->hasta(),
            ])
            ->selectRaw('
                pe.razon_social as cliente,
                COUNT(DISTINCT v.id) as total_ventas,
                SUM(pv.subtotal_venta) as venta_total,
                SUM(pv.base_imponible) as base_imponible,
                SUM(pv.costo_total) as costo_total,
                SUM(pv.utilidad_bruta) as utilidad_bruta,
                CASE
                    WHEN SUM(pv.base_imponible) > 0
                    THEN ROUND((SUM(pv.utilidad_bruta) / SUM(pv.base_imponible)) * 100, 2)
                    ELSE 0
                END as margen_porcentaje
            ')
            ->groupBy('c.id', 'pe.razon_social')
            ->orderByDesc('utilidad_bruta')
            ->get();
    }

    public function utilidadPorVendedor(UtilidadFilterDTO $filters): Collection
    {
        return DB::table('producto_venta as pv')
            ->join('ventas as v', 'v.id', '=', 'pv.venta_id')
            ->join('users as u', 'u.id', '=', 'v.user_id')
            ->whereBetween('v.fecha_hora', [
                $filters->desde(),
                $filters->hasta(),
            ])
            ->selectRaw('
                u.name as vendedor,
                COUNT(DISTINCT v.id) as total_ventas,
                SUM(pv.subtotal_venta) as venta_total,
                SUM(pv.base_imponible) as base_imponible,
                SUM(pv.costo_total) as costo_total,
                SUM(pv.utilidad_bruta) as utilidad_bruta,
                CASE
                    WHEN SUM(pv.base_imponible) > 0
                    THEN ROUND((SUM(pv.utilidad_bruta) / SUM(pv.base_imponible)) * 100, 2)
                    ELSE 0
                END as margen_porcentaje
            ')
            ->groupBy('u.id', 'u.name')
            ->orderByDesc('utilidad_bruta')
            ->get();
    }

    public function obtenerIndicadoresGestion(UtilidadFilterDTO $filters): array
{
    $resumen = $this->obtenerResumen($filters);

    $productos = $this->utilidadPorProducto($filters);

    $productoMasRentable = $productos->first();

    $productoMenorMargen = $productos
        ->filter(fn ($item) => (float) $item->base_imponible > 0)
        ->sortBy('margen_porcentaje')
        ->first();

    $detallesConPerdida = $this->baseQuery($filters)
        ->where('pv.utilidad_bruta', '<', 0)
        ->count();

    $detallesSinCosto = $this->baseQuery($filters)
        ->where('pv.costo_unitario', '<=', 0)
        ->count();

    $detallesPrecioCero = $this->baseQuery($filters)
        ->where('pv.precio_venta', '<=', 0)
        ->count();

    $ticketPromedio = $resumen['total_ventas'] > 0
        ? round($resumen['venta_total'] / $resumen['total_ventas'], 2)
        : 0;

    $utilidadPromedioPorVenta = $resumen['total_ventas'] > 0
        ? round($resumen['utilidad_bruta'] / $resumen['total_ventas'], 2)
        : 0;

    $costoSobreBase = $resumen['base_imponible'] > 0
        ? round(($resumen['costo_total'] / $resumen['base_imponible']) * 100, 2)
        : 0;

    $igvSobreCobrado = $resumen['venta_total'] > 0
        ? round(($resumen['igv'] / $resumen['venta_total']) * 100, 2)
        : 0;

    return [
        'ticket_promedio' => $ticketPromedio,
        'utilidad_promedio_por_venta' => $utilidadPromedioPorVenta,
        'costo_sobre_base_porcentaje' => $costoSobreBase,
        'igv_sobre_cobrado_porcentaje' => $igvSobreCobrado,
        'producto_mas_rentable' => $productoMasRentable,
        'producto_menor_margen' => $productoMenorMargen,
        'detalles_con_perdida' => $detallesConPerdida,
        'detalles_sin_costo' => $detallesSinCosto,
        'detalles_precio_cero' => $detallesPrecioCero,
    ];
}

    public function obtenerDiagnostico(UtilidadFilterDTO $filters): array
    {
        $resumen = $this->obtenerResumen($filters);
        $indicadores = $this->obtenerIndicadoresGestion($filters);

        $mensajes = [];

        if ($resumen['total_ventas'] === 0) {
            return [[
                'tipo' => 'secondary',
                'titulo' => 'Sin ventas en el periodo',
                'mensaje' => 'No hay ventas registradas en el rango seleccionado. Registra ventas para generar análisis de utilidad.',
            ]];
        }

        if ($indicadores['detalles_sin_costo'] > 0) {
            $mensajes[] = [
                'tipo' => 'danger',
                'titulo' => 'Ventas sin costo',
                'mensaje' => 'Hay ' . $indicadores['detalles_sin_costo'] . ' detalle(s) vendido(s) sin costo unitario. La utilidad podría estar inflada.',
            ];
        }

        if ($indicadores['detalles_precio_cero'] > 0) {
            $mensajes[] = [
                'tipo' => 'warning',
                'titulo' => 'Precio de venta en cero',
                'mensaje' => 'Hay ' . $indicadores['detalles_precio_cero'] . ' detalle(s) con precio cero. Revisa el registro comercial del producto.',
            ];
        }

        if ($indicadores['detalles_con_perdida'] > 0) {
            $mensajes[] = [
                'tipo' => 'danger',
                'titulo' => 'Ventas con pérdida',
                'mensaje' => 'Se detectaron ' . $indicadores['detalles_con_perdida'] . ' detalle(s) con utilidad negativa.',
            ];
        }

        if ($indicadores['costo_sobre_base_porcentaje'] >= 90) {
            $mensajes[] = [
                'tipo' => 'warning',
                'titulo' => 'Costo demasiado alto',
                'mensaje' => 'El costo representa el ' . $indicadores['costo_sobre_base_porcentaje'] . '% de la base imponible. El margen es muy estrecho.',
            ];
        }

        if ($resumen['margen_porcentaje'] < 10 && $resumen['total_ventas'] > 0) {
            $mensajes[] = [
                'tipo' => 'warning',
                'titulo' => 'Margen bajo',
                'mensaje' => 'El margen bruto del periodo es menor al 10%. Conviene revisar precios, descuentos o costos.',
            ];
        }

        if (empty($mensajes)) {
            $mensajes[] = [
                'tipo' => 'success',
                'titulo' => 'Periodo saludable',
                'mensaje' => 'No se detectaron inconsistencias críticas. La utilidad está calculada separando correctamente el IGV.',
            ];
        }

        return $mensajes;
    }
    public function utilidadPorProductoPaginado(
    UtilidadFilterDTO $filters,
    int $perPage = 10
    ): LengthAwarePaginator {
        return $this->baseQuery($filters)
            ->selectRaw('
                p.id,
                p.codigo,
                p.nombre,
                SUM(pv.cantidad) as cantidad_vendida,
                SUM(pv.subtotal_venta) as venta_total,
                SUM(pv.base_imponible) as base_imponible,
                SUM(pv.igv) as igv,
                SUM(pv.costo_total) as costo_total,
                SUM(pv.utilidad_bruta) as utilidad_bruta,
                CASE
                    WHEN SUM(pv.base_imponible) > 0
                    THEN ROUND((SUM(pv.utilidad_bruta) / SUM(pv.base_imponible)) * 100, 2)
                    ELSE 0
                END as margen_porcentaje
            ')
            ->groupBy('p.id', 'p.codigo', 'p.nombre')
            ->orderByDesc('utilidad_bruta')
            ->paginate($perPage, ['*'], 'productos_page')
            ->withQueryString();
    }

    public function utilidadPorCategoriaPaginado(
        UtilidadFilterDTO $filters,
        int $perPage = 5
    ): LengthAwarePaginator {
        return $this->baseQuery($filters)
            ->leftJoin('categorias as c', 'c.id', '=', 'p.categoria_id')
            ->leftJoin('caracteristicas as cc', 'cc.id', '=', 'c.caracteristica_id')
            ->selectRaw("
                COALESCE(cc.nombre, 'Sin categoría') as categoria,
                SUM(pv.cantidad) as cantidad_vendida,
                SUM(pv.subtotal_venta) as venta_total,
                SUM(pv.base_imponible) as base_imponible,
                SUM(pv.igv) as igv,
                SUM(pv.costo_total) as costo_total,
                SUM(pv.utilidad_bruta) as utilidad_bruta,
                CASE
                    WHEN SUM(pv.base_imponible) > 0
                    THEN ROUND((SUM(pv.utilidad_bruta) / SUM(pv.base_imponible)) * 100, 2)
                    ELSE 0
                END as margen_porcentaje
            ")
            ->groupBy('c.id', 'cc.nombre')
            ->orderByDesc('utilidad_bruta')
            ->paginate($perPage, ['*'], 'categorias_page')
            ->withQueryString();
    }

    public function utilidadPorMarcaPaginado(
        UtilidadFilterDTO $filters,
        int $perPage = 5
    ): LengthAwarePaginator {
        return $this->baseQuery($filters)
            ->leftJoin('marcas as m', 'm.id', '=', 'p.marca_id')
            ->leftJoin('caracteristicas as cm', 'cm.id', '=', 'm.caracteristica_id')
            ->selectRaw("
                COALESCE(cm.nombre, 'Sin marca') as marca,
                SUM(pv.cantidad) as cantidad_vendida,
                SUM(pv.subtotal_venta) as venta_total,
                SUM(pv.base_imponible) as base_imponible,
                SUM(pv.igv) as igv,
                SUM(pv.costo_total) as costo_total,
                SUM(pv.utilidad_bruta) as utilidad_bruta,
                CASE
                    WHEN SUM(pv.base_imponible) > 0
                    THEN ROUND((SUM(pv.utilidad_bruta) / SUM(pv.base_imponible)) * 100, 2)
                    ELSE 0
                END as margen_porcentaje
            ")
            ->groupBy('m.id', 'cm.nombre')
            ->orderByDesc('utilidad_bruta')
            ->paginate($perPage, ['*'], 'marcas_page')
            ->withQueryString();
    }

    public function utilidadPorClientePaginado(
        UtilidadFilterDTO $filters,
        int $perPage = 5
    ): LengthAwarePaginator {
        return DB::table('producto_venta as pv')
            ->join('ventas as v', 'v.id', '=', 'pv.venta_id')
            ->join('clientes as c', 'c.id', '=', 'v.cliente_id')
            ->join('personas as pe', 'pe.id', '=', 'c.persona_id')
            ->whereBetween('v.fecha_hora', [
                $filters->desde(),
                $filters->hasta(),
            ])
            ->selectRaw('
                pe.razon_social as cliente,
                COUNT(DISTINCT v.id) as total_ventas,
                SUM(pv.subtotal_venta) as venta_total,
                SUM(pv.base_imponible) as base_imponible,
                SUM(pv.igv) as igv,
                SUM(pv.costo_total) as costo_total,
                SUM(pv.utilidad_bruta) as utilidad_bruta,
                CASE
                    WHEN SUM(pv.base_imponible) > 0
                    THEN ROUND((SUM(pv.utilidad_bruta) / SUM(pv.base_imponible)) * 100, 2)
                    ELSE 0
                END as margen_porcentaje
            ')
            ->groupBy('c.id', 'pe.razon_social')
            ->orderByDesc('utilidad_bruta')
            ->paginate($perPage, ['*'], 'clientes_page')
            ->withQueryString();
    }

    public function utilidadPorVendedorPaginado(
        UtilidadFilterDTO $filters,
        int $perPage = 5
    ): LengthAwarePaginator {
        return DB::table('producto_venta as pv')
            ->join('ventas as v', 'v.id', '=', 'pv.venta_id')
            ->join('users as u', 'u.id', '=', 'v.user_id')
            ->whereBetween('v.fecha_hora', [
                $filters->desde(),
                $filters->hasta(),
            ])
            ->selectRaw('
                u.name as vendedor,
                COUNT(DISTINCT v.id) as total_ventas,
                SUM(pv.subtotal_venta) as venta_total,
                SUM(pv.base_imponible) as base_imponible,
                SUM(pv.igv) as igv,
                SUM(pv.costo_total) as costo_total,
                SUM(pv.utilidad_bruta) as utilidad_bruta,
                CASE
                    WHEN SUM(pv.base_imponible) > 0
                    THEN ROUND((SUM(pv.utilidad_bruta) / SUM(pv.base_imponible)) * 100, 2)
                    ELSE 0
                END as margen_porcentaje
            ')
            ->groupBy('u.id', 'u.name')
            ->orderByDesc('utilidad_bruta')
            ->paginate($perPage, ['*'], 'vendedores_page')
            ->withQueryString();
    }

    public function utilidadPorDia(UtilidadFilterDTO $filters): Collection
    {
        return DB::table('producto_venta as pv')
            ->join('ventas as v', 'v.id', '=', 'pv.venta_id')
            ->whereBetween('v.fecha_hora', [
                $filters->desde(),
                $filters->hasta(),
            ])
            ->selectRaw('
                DATE(v.fecha_hora) as fecha,
                COUNT(DISTINCT v.id) as total_ventas,
                SUM(pv.subtotal_venta) as venta_total,
                SUM(pv.base_imponible) as base_imponible,
                SUM(pv.igv) as igv,
                SUM(pv.costo_total) as costo_total,
                SUM(pv.utilidad_bruta) as utilidad_bruta,
                CASE
                    WHEN SUM(pv.base_imponible) > 0
                    THEN ROUND((SUM(pv.utilidad_bruta) / SUM(pv.base_imponible)) * 100, 2)
                    ELSE 0
                END as margen_porcentaje
            ')
            ->groupBy(DB::raw('DATE(v.fecha_hora)'))
            ->orderBy('fecha')
            ->get();
    }

    public function topProductosPorUtilidad(
        UtilidadFilterDTO $filters,
        int $limit = 5
    ): Collection {
        return $this->baseQuery($filters)
            ->selectRaw('
                p.id,
                p.codigo,
                p.nombre,
                SUM(pv.cantidad) as cantidad_vendida,
                SUM(pv.base_imponible) as base_imponible,
                SUM(pv.costo_total) as costo_total,
                SUM(pv.utilidad_bruta) as utilidad_bruta,
                CASE
                    WHEN SUM(pv.base_imponible) > 0
                    THEN ROUND((SUM(pv.utilidad_bruta) / SUM(pv.base_imponible)) * 100, 2)
                    ELSE 0
                END as margen_porcentaje
            ')
            ->groupBy('p.id', 'p.codigo', 'p.nombre')
            ->orderByDesc('utilidad_bruta')
            ->limit($limit)
            ->get();
    }

    public function productosConMenorMargen(
        UtilidadFilterDTO $filters,
        int $limit = 5
    ): Collection {
        return $this->baseQuery($filters)
            ->selectRaw('
                p.id,
                p.codigo,
                p.nombre,
                SUM(pv.cantidad) as cantidad_vendida,
                SUM(pv.base_imponible) as base_imponible,
                SUM(pv.costo_total) as costo_total,
                SUM(pv.utilidad_bruta) as utilidad_bruta,
                CASE
                    WHEN SUM(pv.base_imponible) > 0
                    THEN ROUND((SUM(pv.utilidad_bruta) / SUM(pv.base_imponible)) * 100, 2)
                    ELSE 0
                END as margen_porcentaje
            ')
            ->groupBy('p.id', 'p.codigo', 'p.nombre')
            ->havingRaw('SUM(pv.base_imponible) > 0')
            ->orderBy('margen_porcentaje')
            ->limit($limit)
            ->get();
    }
}