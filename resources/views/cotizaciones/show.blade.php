@extends('layouts.app')

@section('title','Detalle de cotización')

@section('content')
@php
    $simbolo = $empresa?->moneda?->simbolo ?? 'S/';
    $money = fn($value) => number_format((float) $value, 2);
    $percent = fn($value) => number_format((float) $value, 2);
@endphp

<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Detalle de Cotización</h1>

    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('cotizaciones.index') }}">Cotizaciones</a></li>
        <li class="breadcrumb-item active">{{ $cotizacion->numero }}</li>
    </ol>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">Información comercial</div>

                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <strong>Número:</strong><br>
                            {{ $cotizacion->numero }}
                        </div>

                        <div class="col-md-4">
                            <strong>Fecha emisión:</strong><br>
                            {{ $cotizacion->fecha_emision?->format('d/m/Y H:i') }}
                        </div>

                        <div class="col-md-4">
                            <strong>Fecha vencimiento:</strong><br>
                            {{ $cotizacion->fecha_vencimiento?->format('d/m/Y') ?? '-' }}
                        </div>

                        <div class="col-md-6">
                            <strong>Cliente:</strong><br>
                            {{ $cotizacion->cliente?->persona?->razon_social ?? '-' }}
                        </div>

                        <div class="col-md-6">
                            <strong>Vendedor:</strong><br>
                            {{ $cotizacion->usuario?->name ?? '-' }}
                        </div>

                        <div class="col-md-6">
                            <strong>Estado:</strong><br>
                            @php
                                $estadoClass = match ($cotizacion->estado) {
                                    'BORRADOR' => 'secondary',
                                    'EMITIDA' => 'primary',
                                    'ACEPTADA' => 'success',
                                    'RECHAZADA' => 'danger',
                                    'VENCIDA' => 'warning',
                                    'CONVERTIDA' => 'dark',
                                    default => 'secondary',
                                };
                            @endphp

                            <span class="badge text-bg-{{ $estadoClass }}">
                                {{ $cotizacion->estado }}
                            </span>
                        </div>

                        <div class="col-md-6">
                            <strong>Venta generada:</strong><br>
                            @if ($cotizacion->venta_id)
                                Venta #{{ $cotizacion->venta_id }}
                            @else
                                <span class="text-muted">No convertida</span>
                            @endif
                        </div>

                        <div class="col-12">
                            <strong>Observación:</strong><br>
                            {{ $cotizacion->observacion ?: 'Sin observación.' }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">Detalle de productos</div>

                <div class="card-body table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th>Código</th>
                                <th>Producto</th>
                                <th class="text-end">Cantidad</th>
                                <th class="text-end">Precio final</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Base</th>
                                <th class="text-end">IGV</th>
                                <th class="text-end">Utilidad estimada</th>
                                <th class="text-end">Margen</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($cotizacion->productos as $producto)
                            <tr>
                                <td>{{ $producto->codigo }}</td>
                                <td>{{ $producto->nombre }}</td>
                                <td class="text-end">{{ $producto->pivot->cantidad }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($producto->pivot->precio_venta) }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($producto->pivot->subtotal_venta) }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($producto->pivot->base_imponible) }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($producto->pivot->igv) }}</td>
                                <td class="text-end fw-bold">{{ $simbolo }} {{ $money($producto->pivot->utilidad_estimada) }}</td>
                                <td class="text-end">
                                    {{ $percent($producto->pivot->margen_estimado) }}%
                                </td>
                            </tr>
                            @endforeach
                        </tbody>

                        <tfoot>
                            <tr class="table-dark fw-bold">
                                <td colspan="4" class="text-end">Totales</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($cotizacion->total) }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($cotizacion->subtotal) }}</td>
                                <td class="text-end">{{ $simbolo }} {{ $money($cotizacion->impuesto) }}</td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">Resumen financiero</div>

                <div class="card-body">
                    <div class="mb-3">
                        <div class="text-muted">Total cotizado</div>
                        <h3>{{ $simbolo }} {{ $money($cotizacion->total) }}</h3>
                        <small>Importe final con IGV incluido.</small>
                    </div>

                    <hr>

                    <div class="mb-3">
                        <div class="text-muted">Base imponible</div>
                        <h4>{{ $simbolo }} {{ $money($cotizacion->subtotal) }}</h4>
                    </div>

                    <div class="mb-3">
                        <div class="text-muted">IGV incluido</div>
                        <h4>{{ $simbolo }} {{ $money($cotizacion->impuesto) }}</h4>
                    </div>

                    <div>
                        <div class="text-muted">Estado comercial</div>
                        <span class="badge text-bg-{{ $estadoClass }}">
                            {{ $cotizacion->estado }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="card border-info mb-4">
                <div class="card-header">Lectura</div>

                <div class="card-body">
                    <p>
                        Esta cotización representa una propuesta comercial.
                        Todavía no afecta inventario, caja ni kardex.
                    </p>

                    <p class="mb-0">
                        Cuando se convierta en venta, recién generará los movimientos reales del sistema.
                    </p>
                </div>
            </div>

            <div class="d-grid gap-2">
                <a href="{{ route('cotizaciones.pdf', $cotizacion) }}" target="_blank" class="btn btn-danger">
                    Exportar PDF
                </a>

                <a href="{{ route('cotizaciones.index') }}" class="btn btn-secondary">
                    Volver
                </a>

                @can('convertir-cotizacion')
                    @if ($cotizacion->puedeConvertirse())
                        <button type="button" class="btn btn-success" disabled>
                            Convertir a venta
                        </button>
                        <small class="text-muted">
                            Este botón se habilitará en el siguiente bloque.
                        </small>
                    @endif
                @endcan
            </div>
        </div>
    </div>
</div>
@endsection 