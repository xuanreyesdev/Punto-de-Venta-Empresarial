@extends('layouts.app')

@section('title','Utilidades')

@section('content')
@php
    $simbolo = $empresa?->moneda?->simbolo ?? 'S/';
    $money = fn($value) => number_format((float) $value, 2);
    $percent = fn($value) => number_format((float) $value, 2);
@endphp

<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Centro de Utilidades</h1>

    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item active">Utilidades</li>
    </ol>

    <div class="alert alert-info">
        <strong>Lectura del módulo:</strong>
        el total cobrado incluye IGV. La utilidad se calcula sobre la base imponible, no sobre el total cobrado,
        para evitar inflar la ganancia con impuesto.
    </div>

    <div class="card mb-4">
        <div class="card-header">
            Filtros de análisis
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('utilidades.index') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="fecha_inicio" class="form-label">Fecha inicio</label>
                        <input type="date"
                            name="fecha_inicio"
                            id="fecha_inicio"
                            class="form-control"
                            value="{{ $filters->fechaInicio }}">
                    </div>

                    <div class="col-md-4">
                        <label for="fecha_fin" class="form-label">Fecha fin</label>
                        <input type="date"
                            name="fecha_fin"
                            id="fecha_fin"
                            class="form-control"
                            value="{{ $filters->fechaFin }}">
                    </div>

                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary">
                            Analizar
                        </button>

                        <a href="{{ route('utilidades.index') }}" class="btn btn-secondary">
                            Limpiar
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Diagnóstico --}}
    <div class="row g-3 mb-4">
        @foreach ($diagnostico as $item)
        <div class="col-md-6">
            <div class="alert alert-{{ $item['tipo'] }} mb-0 h-100">
                <strong>{{ $item['titulo'] }}:</strong>
                {{ $item['mensaje'] }}
            </div>
        </div>
        @endforeach
    </div>

    {{-- KPIs financieros --}}
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card border-primary h-100">
                <div class="card-body">
                    <div class="text-muted">Total cobrado</div>
                    <h3>{{ $simbolo }} {{ $money($resumen['venta_total']) }}</h3>
                    <small>Dinero facturado/cobrado al cliente, con IGV incluido.</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-info h-100">
                <div class="card-body">
                    <div class="text-muted">Base imponible</div>
                    <h3>{{ $simbolo }} {{ $money($resumen['base_imponible']) }}</h3>
                    <small>Venta real del negocio antes del IGV.</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-warning h-100">
                <div class="card-body">
                    <div class="text-muted">IGV incluido</div>
                    <h3>{{ $simbolo }} {{ $money($resumen['igv']) }}</h3>
                    <small>Impuesto separado del precio final.</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-danger h-100">
                <div class="card-body">
                    <div class="text-muted">Costo vendido</div>
                    <h3>{{ $simbolo }} {{ $money($resumen['costo_total']) }}</h3>
                    <small>Costo histórico de los productos vendidos.</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-success h-100">
                <div class="card-body">
                    <div class="text-muted">Utilidad bruta real</div>
                    <h3>{{ $simbolo }} {{ $money($resumen['utilidad_bruta']) }}</h3>
                    <small>Base imponible menos costo vendido.</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-secondary h-100">
                <div class="card-body">
                    <div class="text-muted">Margen bruto</div>
                    <h3>{{ $percent($resumen['margen_porcentaje']) }}%</h3>
                    <small>Utilidad sobre base imponible.</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-dark h-100">
                <div class="card-body">
                    <div class="text-muted">Ticket promedio</div>
                    <h3>{{ $simbolo }} {{ $money($indicadores['ticket_promedio']) }}</h3>
                    <small>Promedio cobrado por venta.</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-dark h-100">
                <div class="card-body">
                    <div class="text-muted">Utilidad promedio</div>
                    <h3>{{ $simbolo }} {{ $money($indicadores['utilidad_promedio_por_venta']) }}</h3>
                    <small>Ganancia bruta promedio por venta.</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Lectura gerencial --}}
    <div class="card mb-4">
        <div class="card-header">
            Lectura gerencial del periodo
        </div>
        <div class="card-body">
            <div class="row g-4">
                <div class="col-lg-4">
                    <h6 class="fw-bold">Estructura del ingreso</h6>
                    <p class="mb-1">
                        De cada {{ $simbolo }} {{ $money($resumen['venta_total']) }} cobrados,
                        {{ $simbolo }} {{ $money($resumen['base_imponible']) }} corresponden a venta real
                        y {{ $simbolo }} {{ $money($resumen['igv']) }} corresponden a IGV.
                    </p>
                    <small class="text-muted">
                        El IGV representa {{ $percent($indicadores['igv_sobre_cobrado_porcentaje']) }}% del total cobrado.
                    </small>
                </div>

                <div class="col-lg-4">
                    <h6 class="fw-bold">Eficiencia comercial</h6>
                    <p class="mb-1">
                        El costo vendido representa
                        {{ $percent($indicadores['costo_sobre_base_porcentaje']) }}%
                        de la base imponible.
                    </p>
                    <small class="text-muted">
                        Mientras menor sea este porcentaje, mayor espacio de utilidad tiene el negocio.
                    </small>
                </div>

                <div class="col-lg-4">
                    <h6 class="fw-bold">Resultado bruto</h6>
                    <p class="mb-1">
                        La utilidad bruta del periodo es
                        {{ $simbolo }} {{ $money($resumen['utilidad_bruta']) }},
                        con un margen de {{ $percent($resumen['margen_porcentaje']) }}%.
                    </p>
                    <small class="text-muted">
                        Este resultado todavía no descuenta gastos operativos, sueldos, alquileres ni otros gastos.
                    </small>
                </div>
            </div>

            <hr>

            <div class="row g-4">
                <div class="col-md-6">
                    <h6 class="fw-bold">Producto que más utilidad aporta</h6>
                    @if ($indicadores['producto_mas_rentable'])
                        <p class="mb-1">
                            {{ $indicadores['producto_mas_rentable']->nombre }}
                        </p>
                        <small class="text-muted">
                            Utilidad:
                            {{ $simbolo }} {{ $money($indicadores['producto_mas_rentable']->utilidad_bruta) }}
                            |
                            Margen:
                            {{ $percent($indicadores['producto_mas_rentable']->margen_porcentaje) }}%
                        </small>
                    @else
                        <p class="text-muted mb-0">Sin información suficiente.</p>
                    @endif
                </div>

                <div class="col-md-6">
                    <h6 class="fw-bold">Producto que requiere revisión</h6>
                    @if ($indicadores['producto_menor_margen'])
                        <p class="mb-1">
                            {{ $indicadores['producto_menor_margen']->nombre }}
                        </p>
                        <small class="text-muted">
                            Utilidad:
                            {{ $simbolo }} {{ $money($indicadores['producto_menor_margen']->utilidad_bruta) }}
                            |
                            Margen:
                            {{ $percent($indicadores['producto_menor_margen']->margen_porcentaje) }}%
                        </small>
                    @else
                        <p class="text-muted mb-0">Sin información suficiente.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @php
    $tendenciaLabels = $tendenciaDiaria->pluck('fecha')->values();

    $tendenciaBase = $tendenciaDiaria
        ->pluck('base_imponible')
        ->map(fn ($value) => round((float) $value, 2))
        ->values();

    $tendenciaCosto = $tendenciaDiaria
        ->pluck('costo_total')
        ->map(fn ($value) => round((float) $value, 2))
        ->values();

    $tendenciaUtilidad = $tendenciaDiaria
        ->pluck('utilidad_bruta')
        ->map(fn ($value) => round((float) $value, 2))
        ->values();

    $topProductoLabels = $topProductosUtilidad->pluck('nombre')->values();

    $topProductoUtilidad = $topProductosUtilidad
        ->pluck('utilidad_bruta')
        ->map(fn ($value) => round((float) $value, 2))
        ->values();

    $menorMargenLabels = $productosMenorMargen->pluck('nombre')->values();

    $menorMargenData = $productosMenorMargen
        ->pluck('margen_porcentaje')
        ->map(fn ($value) => round((float) $value, 2))
        ->values();

    $composicionDinero = [
        round((float) $resumen['igv'], 2),
        round((float) $resumen['costo_total'], 2),
        round((float) $resumen['utilidad_bruta'], 2),
    ];
    @endphp

    <div class="card mb-4">
        <div class="card-header">
            Panel visual de rentabilidad
        </div>

        <div class="card-body">
            <div class="row g-4">
                <div class="col-lg-8">
                    <h6 class="fw-bold">Tendencia diaria</h6>
                    <p class="text-muted small mb-2">
                        Compara venta neta, costo vendido y utilidad bruta por día.
                    </p>
                    <canvas id="chartTendenciaDiaria" height="120"></canvas>
                </div>

                <div class="col-lg-4">
                    <h6 class="fw-bold">Composición del dinero cobrado</h6>
                    <p class="text-muted small mb-2">
                        Separa IGV, costo y utilidad para no confundir caja con ganancia.
                    </p>
                    <canvas id="chartComposicionDinero" height="180"></canvas>
                </div>

                <div class="col-lg-6">
                    <h6 class="fw-bold">Top productos por utilidad</h6>
                    <p class="text-muted small mb-2">
                        Identifica qué productos aportan más ganancia bruta.
                    </p>
                    <canvas id="chartTopProductosUtilidad" height="160"></canvas>
                </div>

                <div class="col-lg-6">
                    <h6 class="fw-bold">Productos con menor margen</h6>
                    <p class="text-muted small mb-2">
                        Ayuda a detectar productos que venden, pero dejan poca utilidad.
                    </p>
                    <canvas id="chartMenorMargen" height="160"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    {{-- Tabla producto --}}
    <div class="card mb-4">
        <div class="card-header">
            Rentabilidad por producto
        </div>
        @php
            $productoPage = $porProducto->getCollection();

            $productoTotalesPagina = [
                'cantidad' => $productoPage->sum('cantidad_vendida'),
                'venta_total' => $productoPage->sum('venta_total'),
                'base_imponible' => $productoPage->sum('base_imponible'),
                'igv' => $productoPage->sum('igv'),
                'costo_total' => $productoPage->sum('costo_total'),
                'utilidad_bruta' => $productoPage->sum('utilidad_bruta'),
            ];

            $productoMargenPagina = $productoTotalesPagina['base_imponible'] > 0
                ? ($productoTotalesPagina['utilidad_bruta'] / $productoTotalesPagina['base_imponible']) * 100
                : 0;
        @endphp
        <div class="card-body table-responsive">
            
            <table class="table table-striped table-hover align-middle">
                <thead class="table-primary">
                    <tr>
                        <th>Código</th>
                        <th>Producto</th>
                        <th class="text-end">Cantidad</th>
                        <th class="text-end">Total cobrado</th>
                        <th class="text-end">Base sin IGV</th>
                        <th class="text-end">IGV</th>
                        <th class="text-end">Costo</th>
                        <th class="text-end">Utilidad bruta sin IGV</th>
                        <th class="text-end">Margen</th>
                        <th>Lectura</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($porProducto as $item)
                    <tr>
                        <td>{{ $item->codigo }}</td>
                        <td>{{ $item->nombre }}</td>
                        <td class="text-end">{{ $item->cantidad_vendida }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($item->venta_total) }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($item->base_imponible) }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($item->igv ?? 0) }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($item->costo_total) }}</td>
                        <td class="text-end fw-bold">{{ $simbolo }} {{ $money($item->utilidad_bruta) }}</td>
                        <td class="text-end">{{ $percent($item->margen_porcentaje) }}%</td>
                        <td>
                            @if ((float) $item->utilidad_bruta < 0)
                                <span class="badge bg-danger">Pérdida</span>
                            @elseif ((float) $item->margen_porcentaje < 10)
                                <span class="badge bg-warning text-dark">Margen bajo</span>
                            @elseif ((float) $item->margen_porcentaje >= 30)
                                <span class="badge bg-success">Rentable</span>
                            @else
                                <span class="badge bg-primary">Estable</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted">
                            No hay datos para el rango seleccionado.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                    <tfoot>
                    <tr class="table-secondary fw-bold">
                        <td colspan="2">Subtotal de esta página</td>
                        <td class="text-end">{{ $productoTotalesPagina['cantidad'] }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($productoTotalesPagina['venta_total']) }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($productoTotalesPagina['base_imponible']) }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($productoTotalesPagina['igv']) }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($productoTotalesPagina['costo_total']) }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($productoTotalesPagina['utilidad_bruta']) }}</td>
                        <td class="text-end">{{ $percent($productoMargenPagina) }}%</td>
                        <td>Página actual</td>
                    </tr>

                    <tr class="table-dark fw-bold">
                        <td colspan="2">Total general del periodo</td>
                        <td class="text-end">{{ $resumen['cantidad_vendida'] }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($resumen['venta_total']) }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($resumen['base_imponible']) }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($resumen['igv']) }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($resumen['costo_total']) }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($resumen['utilidad_bruta']) }}</td>
                        <td class="text-end">{{ $percent($resumen['margen_porcentaje']) }}%</td>
                        <td>Periodo completo</td>
                    </tr>
                </tfoot>
            </table>
                <div class="mt-3">
                    {{ $porProducto->links() }}
                </div>
        </div>
    </div>

    <div class="row">
        {{-- Categoría --}}
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header">Utilidad por categoría</div>
                <div class="card-body table-responsive">
                        @php
                            $categoriaPage = $porCategoria->getCollection();

                            $categoriaTotalesPagina = [
                                'base_imponible' => $categoriaPage->sum('base_imponible'),
                                'costo_total' => $categoriaPage->sum('costo_total'),
                                'utilidad_bruta' => $categoriaPage->sum('utilidad_bruta'),
                            ];

                            $categoriaMargenPagina = $categoriaTotalesPagina['base_imponible'] > 0
                                ? ($categoriaTotalesPagina['utilidad_bruta'] / $categoriaTotalesPagina['base_imponible']) * 100
                                : 0;
                        @endphp
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>Categoría</th>
                                <th class="text-end">Base</th>
                                <th class="text-end">Costo</th>
                                <th class="text-end">Utilidad</th>
                                <th class="text-end">Margen</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($porCategoria as $item)
                            <tr>
                                <td>{{ $item->categoria }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($item->base_imponible) }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($item->costo_total) }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($item->utilidad_bruta) }}</td>
                                <td class="text-end">{{ $percent($item->margen_porcentaje) }}%</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">Sin datos</td>
                            </tr>
                            @endforelse
                        </tbody>
                            <tfoot>
                                <tr class="table-secondary fw-bold">
                                    <td>Subtotal página</td>
                                    <td class="text-end">{{ $simbolo }} {{ $money($categoriaTotalesPagina['base_imponible']) }}</td>
                                    <td class="text-end">{{ $simbolo }} {{ $money($categoriaTotalesPagina['costo_total']) }}</td>
                                    <td class="text-end">{{ $simbolo }} {{ $money($categoriaTotalesPagina['utilidad_bruta']) }}</td>
                                    <td class="text-end">{{ $percent($categoriaMargenPagina) }}%</td>
                                </tr>
                            </tfoot>
                    </table>
                        <div class="mt-2">
                            {{ $porCategoria->links() }}
                        </div>
                </div>
            </div>
        </div>

        {{-- Marca --}}
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header">Utilidad por marca</div>
                <div class="card-body table-responsive">
                    @php
                        $categoriaPage = $porCategoria->getCollection();

                        $categoriaTotalesPagina = [
                            'base_imponible' => $categoriaPage->sum('base_imponible'),
                            'costo_total' => $categoriaPage->sum('costo_total'),
                            'utilidad_bruta' => $categoriaPage->sum('utilidad_bruta'),
                        ];

                        $categoriaMargenPagina = $categoriaTotalesPagina['base_imponible'] > 0
                            ? ($categoriaTotalesPagina['utilidad_bruta'] / $categoriaTotalesPagina['base_imponible']) * 100
                            : 0;
                    @endphp
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>Marca</th>
                                <th class="text-end">Base</th>
                                <th class="text-end">Costo</th>
                                <th class="text-end">Utilidad</th>
                                <th class="text-end">Margen</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($porMarca as $item)
                            <tr>
                                <td>{{ $item->marca }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($item->base_imponible) }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($item->costo_total) }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($item->utilidad_bruta) }}</td>
                                <td class="text-end">{{ $percent($item->margen_porcentaje) }}%</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">Sin datos</td>
                            </tr>
                            @endforelse
                        </tbody>
                            <tfoot>
                            <tr class="table-secondary fw-bold">
                                    <td>Subtotal página</td>
                                    <td class="text-end">{{ $simbolo }} {{ $money($categoriaTotalesPagina['base_imponible']) }}</td>
                                    <td class="text-end">{{ $simbolo }} {{ $money($categoriaTotalesPagina['costo_total']) }}</td>
                                    <td class="text-end">{{ $simbolo }} {{ $money($categoriaTotalesPagina['utilidad_bruta']) }}</td>
                                    <td class="text-end">{{ $percent($categoriaMargenPagina) }}%</td>
                                </tr>
                            </tfoot>
                    </table>
                        <div class="mt-2">
                            {{ $porCategoria->links() }}
                        </div>
                </div>
            </div>
        </div>

        {{-- Cliente --}}
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header">Utilidad por cliente</div>
                <div class="card-body table-responsive">
                        @php
                            $categoriaPage = $porCategoria->getCollection();

                            $categoriaTotalesPagina = [
                                'base_imponible' => $categoriaPage->sum('base_imponible'),
                                'costo_total' => $categoriaPage->sum('costo_total'),
                                'utilidad_bruta' => $categoriaPage->sum('utilidad_bruta'),
                            ];

                            $categoriaMargenPagina = $categoriaTotalesPagina['base_imponible'] > 0
                                ? ($categoriaTotalesPagina['utilidad_bruta'] / $categoriaTotalesPagina['base_imponible']) * 100
                                : 0;
                        @endphp
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th class="text-end">Ventas</th>
                                <th class="text-end">Base</th>
                                <th class="text-end">Costo</th>
                                <th class="text-end">Utilidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($porCliente as $item)
                            <tr>
                                <td>{{ $item->cliente }}</td>
                                <td class="text-end">{{ $item->total_ventas }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($item->base_imponible) }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($item->costo_total) }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($item->utilidad_bruta) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">Sin datos</td>
                            </tr>
                            @endforelse
                        </tbody>
                            <tfoot>
                                <tr class="table-secondary fw-bold">
                                    <td>Subtotal página</td>
                                    <td class="text-end">{{ $simbolo }} {{ $money($categoriaTotalesPagina['base_imponible']) }}</td>
                                    <td class="text-end">{{ $simbolo }} {{ $money($categoriaTotalesPagina['costo_total']) }}</td>
                                    <td class="text-end">{{ $simbolo }} {{ $money($categoriaTotalesPagina['utilidad_bruta']) }}</td>
                                    <td class="text-end">{{ $percent($categoriaMargenPagina) }}%</td>
                                </tr>
                            </tfoot>
                    </table>
                            <div class="mt-2">
                                {{ $porCategoria->links() }}
                            </div>
                </div>
            </div>
        </div>

        {{-- Vendedor --}}
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header">Utilidad por vendedor</div>
                <div class="card-body table-responsive">
                        @php
                            $categoriaPage = $porCategoria->getCollection();

                            $categoriaTotalesPagina = [
                                'base_imponible' => $categoriaPage->sum('base_imponible'),
                                'costo_total' => $categoriaPage->sum('costo_total'),
                                'utilidad_bruta' => $categoriaPage->sum('utilidad_bruta'),
                            ];

                            $categoriaMargenPagina = $categoriaTotalesPagina['base_imponible'] > 0
                                ? ($categoriaTotalesPagina['utilidad_bruta'] / $categoriaTotalesPagina['base_imponible']) * 100
                                : 0;
                        @endphp
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>Vendedor</th>
                                <th class="text-end">Ventas</th>
                                <th class="text-end">Base</th>
                                <th class="text-end">Costo</th>
                                <th class="text-end">Utilidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($porVendedor as $item)
                            <tr>
                                <td>{{ $item->vendedor }}</td>
                                <td class="text-end">{{ $item->total_ventas }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($item->base_imponible) }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($item->costo_total) }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($item->utilidad_bruta) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">Sin datos</td>
                            </tr>
                            @endforelse
                        </tbody>
                            <tfoot>
                                <tr class="table-secondary fw-bold">
                                    <td>Subtotal página</td>
                                    <td class="text-end">{{ $simbolo }} {{ $money($categoriaTotalesPagina['base_imponible']) }}</td>
                                    <td class="text-end">{{ $simbolo }} {{ $money($categoriaTotalesPagina['costo_total']) }}</td>
                                    <td class="text-end">{{ $simbolo }} {{ $money($categoriaTotalesPagina['utilidad_bruta']) }}</td>
                                    <td class="text-end">{{ $percent($categoriaMargenPagina) }}%</td>
                                </tr>
                            </tfoot>
                    </table>
                        <div class="mt-2">
                            {{ $porCategoria->links() }}
                        </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@push('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const moneyFormatter = (value) => {
            return '{{ $simbolo }} ' + Number(value).toFixed(2);
        };

        const tendenciaLabels = @json($tendenciaLabels);
        const tendenciaBase = @json($tendenciaBase);
        const tendenciaCosto = @json($tendenciaCosto);
        const tendenciaUtilidad = @json($tendenciaUtilidad);

        const topProductoLabels = @json($topProductoLabels);
        const topProductoUtilidad = @json($topProductoUtilidad);

        const menorMargenLabels = @json($menorMargenLabels);
        const menorMargenData = @json($menorMargenData);

        const composicionDinero = @json($composicionDinero);

        const chartTendencia = document.getElementById('chartTendenciaDiaria');
        if (chartTendencia) {
            new Chart(chartTendencia, {
                type: 'line',
                data: {
                    labels: tendenciaLabels,
                    datasets: [
                        {
                            label: 'Venta neta',
                            data: tendenciaBase,
                            tension: 0.3
                        },
                        {
                            label: 'Costo',
                            data: tendenciaCosto,
                            tension: 0.3
                        },
                        {
                            label: 'Utilidad bruta',
                            data: tendenciaUtilidad,
                            tension: 0.3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ' + moneyFormatter(context.raw);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            ticks: {
                                callback: function(value) {
                                    return moneyFormatter(value);
                                }
                            }
                        }
                    }
                }
            });
        }

        const chartComposicion = document.getElementById('chartComposicionDinero');
        if (chartComposicion) {
            new Chart(chartComposicion, {
                type: 'doughnut',
                data: {
                    labels: ['IGV', 'Costo vendido', 'Utilidad bruta'],
                    datasets: [
                        {
                            data: composicionDinero
                        }
                    ]
                },
                options: {
                    responsive: true,
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.label + ': ' + moneyFormatter(context.raw);
                                }
                            }
                        }
                    }
                }
            });
        }

        const chartTopProductos = document.getElementById('chartTopProductosUtilidad');
        if (chartTopProductos) {
            new Chart(chartTopProductos, {
                type: 'bar',
                data: {
                    labels: topProductoLabels,
                    datasets: [
                        {
                            label: 'Utilidad bruta',
                            data: topProductoUtilidad
                        }
                    ]
                },
                options: {
                    responsive: true,
                    indexAxis: 'y',
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return moneyFormatter(context.raw);
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            ticks: {
                                callback: function(value) {
                                    return moneyFormatter(value);
                                }
                            }
                        }
                    }
                }
            });
        }

        const chartMenorMargen = document.getElementById('chartMenorMargen');
        if (chartMenorMargen) {
            new Chart(chartMenorMargen, {
                type: 'bar',
                data: {
                    labels: menorMargenLabels,
                    datasets: [
                        {
                            label: 'Margen %',
                            data: menorMargenData
                        }
                    ]
                },
                options: {
                    responsive: true,
                    indexAxis: 'y',
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return Number(context.raw).toFixed(2) + '%';
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            ticks: {
                                callback: function(value) {
                                    return value + '%';
                                }
                            }
                        }
                    }
                }
            });
        }
    });
</script>
@endpush