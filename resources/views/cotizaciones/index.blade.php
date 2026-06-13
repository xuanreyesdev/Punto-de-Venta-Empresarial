@extends('layouts.app')

@section('title','Cotizaciones')

@section('content')
@php
    $simbolo = $empresa?->moneda?->simbolo ?? 'S/';
    $money = fn($value) => number_format((float) $value, 2);
@endphp

<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Cotizaciones</h1>

    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item active">Cotizaciones</li>
    </ol>

    <div class="alert alert-info">
        <strong>Lectura del módulo:</strong>
        una cotización no descuenta inventario, no mueve caja y no genera kardex.
        Solo se convierte en venta cuando el cliente acepta.
    </div>

    @can('crear-cotizacion')
    <div class="mb-4">
        <a href="{{ route('cotizaciones.create') }}" class="btn btn-primary">
            Nueva cotización
        </a>
    </div>
    @endcan

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-file-signature me-1"></i>
            Listado de cotizaciones
        </div>

        <div class="card-body table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-primary">
                    <tr>
                        <th>Número</th>
                        <th>Cliente</th>
                        <th>Fecha emisión</th>
                        <th>Vencimiento</th>
                        <th>Vendedor</th>
                        <th class="text-end">Base</th>
                        <th class="text-end">IGV</th>
                        <th class="text-end">Total</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($cotizaciones as $cotizacion)
                    <tr>
                        <td class="fw-semibold">
                            {{ $cotizacion->numero }}
                        </td>

                        <td>
                            {{ $cotizacion->cliente?->persona?->razon_social ?? 'Sin cliente' }}
                        </td>

                        <td>
                            {{ $cotizacion->fecha_emision?->format('d/m/Y H:i') }}
                        </td>

                        <td>
                            {{ $cotizacion->fecha_vencimiento?->format('d/m/Y') ?? '-' }}
                        </td>

                        <td>
                            {{ $cotizacion->usuario?->name ?? '-' }}
                        </td>

                        <td class="text-end">
                            {{ $simbolo }} {{ $money($cotizacion->subtotal) }}
                        </td>

                        <td class="text-end">
                            {{ $simbolo }} {{ $money($cotizacion->impuesto) }}
                        </td>

                        <td class="text-end fw-bold">
                            {{ $simbolo }} {{ $money($cotizacion->total) }}
                        </td>

                        <td>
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
                        </td>

                        <td>
                            <a href="{{ route('cotizaciones.show', $cotizacion) }}" class="btn btn-sm btn-success">
                                Ver
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted">
                            No hay cotizaciones registradas.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="mt-3">
                {{ $cotizaciones->links() }}
            </div>
        </div>
    </div>
</div>
@endsection