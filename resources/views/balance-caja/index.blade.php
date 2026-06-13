@extends('layouts.app')

@section('title','Balance de Caja')

@section('content')
@php
    $simbolo = $empresa?->moneda?->simbolo ?? 'S/';
    $money = fn($value) => number_format((float) $value, 2);
@endphp

<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Balance de Caja</h1>

    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item active">Balance de Caja</li>
    </ol>

    <div class="alert alert-info">
        <strong>Lectura del módulo:</strong>
        el saldo operativo incluye ventas en efectivo y tarjeta. El efectivo esperado solo considera saldo inicial,
        ventas en efectivo y retiros en efectivo.
    </div>

    {{-- Filtros --}}
    <div class="card mb-4">
        <div class="card-header">Filtros de análisis</div>
        <div class="card-body">
            <form method="GET" action="{{ route('balance-caja.index') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="fecha_inicio" class="form-label">Fecha inicio</label>
                        <input type="date"
                            name="fecha_inicio"
                            id="fecha_inicio"
                            class="form-control"
                            value="{{ $filters->fechaInicio }}">
                    </div>

                    <div class="col-md-3">
                        <label for="fecha_fin" class="form-label">Fecha fin</label>
                        <input type="date"
                            name="fecha_fin"
                            id="fecha_fin"
                            class="form-control"
                            value="{{ $filters->fechaFin }}">
                    </div>

                    <div class="col-md-2">
                        <label for="estado" class="form-label">Estado</label>
                        <select name="estado" id="estado" class="form-select">
                            <option value="TODAS" {{ $filters->estado === 'TODAS' ? 'selected' : '' }}>Todas</option>
                            <option value="ABIERTAS" {{ $filters->estado === 'ABIERTAS' ? 'selected' : '' }}>Abiertas</option>
                            <option value="CERRADAS" {{ $filters->estado === 'CERRADAS' ? 'selected' : '' }}>Cerradas</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label for="user_id" class="form-label">Usuario</label>
                        <select name="user_id" id="user_id" class="form-select">
                            <option value="">Todos</option>
                            @foreach ($usuarios as $usuario)
                                <option value="{{ $usuario->id }}" {{ $filters->userId === $usuario->id ? 'selected' : '' }}>
                                    {{ $usuario->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Analizar</button>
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

    {{-- KPIs --}}
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card border-primary h-100">
                <div class="card-body">
                    <div class="text-muted">Saldo inicial</div>
                    <h4>{{ $simbolo }} {{ $money($resumen['saldo_inicial']) }}</h4>
                    <small>Total de apertura de cajas.</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-success h-100">
                <div class="card-body">
                    <div class="text-muted">Ventas efectivo</div>
                    <h4>{{ $simbolo }} {{ $money($resumen['ventas_efectivo']) }}</h4>
                    <small>Ventas que incrementan efectivo físico.</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-info h-100">
                <div class="card-body">
                    <div class="text-muted">Ventas tarjeta</div>
                    <h4>{{ $simbolo }} {{ $money($resumen['ventas_tarjeta']) }}</h4>
                    <small>Ventas registradas, no efectivo físico.</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-danger h-100">
                <div class="card-body">
                    <div class="text-muted">Retiros</div>
                    <h4>{{ $simbolo }} {{ $money($resumen['total_retiros']) }}</h4>
                    <small>Salidas registradas desde caja.</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-dark h-100">
                <div class="card-body">
                    <div class="text-muted">Saldo operativo esperado</div>
                    <h4>{{ $simbolo }} {{ $money($resumen['saldo_operativo_esperado']) }}</h4>
                    <small>Inicial + ventas totales - retiros.</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-warning h-100">
                <div class="card-body">
                    <div class="text-muted">Efectivo esperado</div>
                    <h4>{{ $simbolo }} {{ $money($resumen['efectivo_esperado']) }}</h4>
                    <small>Inicial + ventas efectivo - retiros efectivo.</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-secondary h-100">
                <div class="card-body">
                    <div class="text-muted">Cajas</div>
                    <h4>{{ $resumen['total_cajas'] }}</h4>
                    <small>
                        Abiertas: {{ $resumen['cajas_abiertas'] }} |
                        Cerradas: {{ $resumen['cajas_cerradas'] }}
                    </small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-secondary h-100">
                <div class="card-body">
                    <div class="text-muted">Ventas registradas</div>
                    <h4>{{ $resumen['cantidad_ventas'] }}</h4>
                    <small>Comprobantes asociados a cajas.</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Lectura gerencial --}}
    <div class="card mb-4">
        <div class="card-header">Lectura gerencial del balance</div>
        <div class="card-body">
            <p class="mb-2">
                En el periodo seleccionado se registraron
                <strong>{{ $resumen['total_cajas'] }}</strong> caja(s),
                con ventas totales por
                <strong>{{ $simbolo }} {{ $money($resumen['total_ventas']) }}</strong>.
            </p>

            <p class="mb-2">
                De ese total,
                <strong>{{ $simbolo }} {{ $money($resumen['ventas_efectivo']) }}</strong>
                corresponde a efectivo y
                <strong>{{ $simbolo }} {{ $money($resumen['ventas_tarjeta']) }}</strong>
                corresponde a tarjeta.
            </p>

            <p class="mb-0">
                El efectivo esperado en caja es
                <strong>{{ $simbolo }} {{ $money($resumen['efectivo_esperado']) }}</strong>.
                Este valor es el más importante para arqueo físico.
            </p>
        </div>
    </div>

    {{-- Tabla --}}
    <div class="card mb-4">
        <div class="card-header">Detalle de cajas</div>
        <div class="card-body table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-primary">
                    <tr>
                        <th>Caja</th>
                        <th>Usuario</th>
                        <th>Estado</th>
                        <th>Apertura</th>
                        <th>Cierre</th>
                        <th class="text-end">Inicial</th>
                        <th class="text-end">Efectivo</th>
                        <th class="text-end">Tarjeta</th>
                        <th class="text-end">Retiros</th>
                        <th class="text-end">Saldo operativo</th>
                        <th class="text-end">Efectivo esperado</th>
                        <th class="text-end">Efectivo contado</th>
                        <th class="text-end">Dif. efectivo</th>
                        <th class="text-end">Saldo final</th>
                        <th class="text-end">Diferencia</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cajas as $caja)
                    <tr>
                        <td>{{ $caja->nombre }}</td>
                        <td>{{ $caja->usuario }}</td>
                        <td>
                            @if ((int) $caja->estado === 1)
                                <span class="badge bg-success">Abierta</span>
                            @else
                                <span class="badge bg-secondary">Cerrada</span>
                            @endif
                        </td>
                        <td>{{ $caja->fecha_hora_apertura }}</td>
                        <td>{{ $caja->fecha_hora_cierre ?? '-' }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($caja->saldo_inicial) }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($caja->ventas_efectivo) }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($caja->ventas_tarjeta) }}</td>
                        <td class="text-end">{{ $simbolo }} {{ $money($caja->total_retiros) }}</td>
                        <td class="text-end fw-bold">{{ $simbolo }} {{ $money($caja->saldo_operativo_esperado) }}</td>
                        <td class="text-end fw-bold">{{ $simbolo }} {{ $money($caja->efectivo_esperado) }}</td>

                        <td class="text-end">
                            {{ $caja->efectivo_contado !== null ? $simbolo . ' ' . $money($caja->efectivo_contado) : '-' }}
                        </td>

                        <td class="text-end">
                            @if ($caja->diferencia_efectivo === null)
                                -
                            @elseif (abs($caja->diferencia_efectivo) <= 0.01)
                                <span class="badge bg-success">{{ $simbolo }} {{ $money($caja->diferencia_efectivo) }}</span>
                            @elseif ($caja->diferencia_efectivo > 0)
                                <span class="badge bg-primary">Sobrante {{ $simbolo }} {{ $money($caja->diferencia_efectivo) }}</span>
                            @else
                                <span class="badge bg-danger">Faltante {{ $simbolo }} {{ $money(abs($caja->diferencia_efectivo)) }}</span>
                            @endif
                        </td>

                        <td class="text-end">
                            {{ $caja->saldo_final !== null ? $simbolo . ' ' . $money($caja->saldo_final) : '-' }}
                        </td>
                        <td class="text-end">
                            @if ($caja->diferencia_operativa === null)
                                -
                            @elseif (abs($caja->diferencia_operativa) <= 0.01)
                                <span class="badge bg-success">{{ $simbolo }} {{ $money($caja->diferencia_operativa) }}</span>
                            @else
                                <span class="badge bg-danger">{{ $simbolo }} {{ $money($caja->diferencia_operativa) }}</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="15" class="text-center text-muted">
                            No hay cajas para el rango seleccionado.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="mt-3">
                {{ $cajas->links() }}
            </div>
        </div>
    </div>
</div>
@endsection