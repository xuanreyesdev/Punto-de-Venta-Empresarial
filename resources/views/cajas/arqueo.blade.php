@extends('layouts.app')

@section('title','Arqueo de Caja')

@section('content')
@php
    $simbolo = $empresa?->moneda?->simbolo ?? 'S/';
    $money = fn($value) => number_format((float) $value, 2);
@endphp

<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Arqueo de Caja</h1>

    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('cajas.index') }}">Cajas</a></li>
        <li class="breadcrumb-item active">Arqueo de Caja</li>
    </ol>

    <div class="alert alert-info">
        <strong>Importante:</strong>
        el efectivo contado debe ser el dinero físico en caja. Las ventas con tarjeta se reportan aparte.
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">Resumen esperado por el sistema</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted">Saldo inicial</div>
                                <h4>{{ $simbolo }} {{ $money($resumen['saldo_inicial']) }}</h4>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted">Ventas efectivo</div>
                                <h4>{{ $simbolo }} {{ $money($resumen['ventas_efectivo']) }}</h4>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted">Ventas tarjeta</div>
                                <h4>{{ $simbolo }} {{ $money($resumen['ventas_tarjeta']) }}</h4>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted">Retiros efectivo</div>
                                <h4>{{ $simbolo }} {{ $money($resumen['retiros_efectivo']) }}</h4>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted">Efectivo esperado</div>
                                <h4 class="text-warning">{{ $simbolo }} {{ $money($resumen['efectivo_esperado']) }}</h4>
                                <small>Inicial + ventas efectivo - retiros efectivo</small>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted">Saldo operativo esperado</div>
                                <h4 class="text-primary">{{ $simbolo }} {{ $money($resumen['saldo_operativo_esperado']) }}</h4>
                                <small>Incluye efectivo y tarjeta</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Registrar arqueo físico</div>
                <div class="card-body">
                    @if ((int) $caja->estado !== 1)
                        <div class="alert alert-secondary">
                            Esta caja ya está cerrada. No se puede registrar un nuevo arqueo.
                        </div>
                    @else
                        <form method="POST" action="{{ route('cajas.cerrar-con-arqueo', $caja) }}">
                            @csrf

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="efectivo_contado" class="form-label">Efectivo contado</label>
                                    <input type="number"
                                        step="0.01"
                                        min="0"
                                        name="efectivo_contado"
                                        id="efectivo_contado"
                                        class="form-control"
                                        value="{{ old('efectivo_contado', $resumen['efectivo_esperado']) }}"
                                        required>
                                    @error('efectivo_contado')
                                        <small class="text-danger">{{ '*'.$message }}</small>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="tarjeta_reportada" class="form-label">Tarjeta reportada</label>
                                    <input type="number"
                                        step="0.01"
                                        min="0"
                                        name="tarjeta_reportada"
                                        id="tarjeta_reportada"
                                        class="form-control"
                                        value="{{ old('tarjeta_reportada', $resumen['ventas_tarjeta']) }}">
                                    @error('tarjeta_reportada')
                                        <small class="text-danger">{{ '*'.$message }}</small>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <label for="observacion_cierre" class="form-label">Observación de cierre</label>
                                    <textarea name="observacion_cierre"
                                        id="observacion_cierre"
                                        rows="3"
                                        class="form-control">{{ old('observacion_cierre') }}</textarea>
                                    @error('observacion_cierre')
                                        <small class="text-danger">{{ '*'.$message }}</small>
                                    @enderror
                                </div>

                                <div class="col-12 text-end">
                                    <a href="{{ route('cajas.index') }}" class="btn btn-secondary">
                                        Volver
                                    </a>

                                    <button type="submit" class="btn btn-danger">
                                        Cerrar caja con arqueo
                                    </button>
                                </div>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">Datos de la caja</div>
                <div class="card-body">
                    <p class="mb-2">
                        <strong>Caja:</strong><br>
                        {{ $caja->nombre }}
                    </p>

                    <p class="mb-2">
                        <strong>Apertura:</strong><br>
                        {{ $caja->fecha_hora_apertura }}
                    </p>

                    <p class="mb-2">
                        <strong>Estado:</strong><br>
                        @if ((int) $caja->estado === 1)
                            <span class="badge bg-success">Abierta</span>
                        @else
                            <span class="badge bg-secondary">Cerrada</span>
                        @endif
                    </p>
                </div>
            </div>

            <div class="card border-warning">
                <div class="card-header">Lectura operativa</div>
                <div class="card-body">
                    <p>
                        El sistema espera
                        <strong>{{ $simbolo }} {{ $money($resumen['efectivo_esperado']) }}</strong>
                        en efectivo físico.
                    </p>

                    <p>
                        Las ventas con tarjeta suman
                        <strong>{{ $simbolo }} {{ $money($resumen['ventas_tarjeta']) }}</strong>
                        y no deben contarse como efectivo.
                    </p>

                    <p class="mb-0 text-muted">
                        Si el efectivo contado es diferente, el sistema registrará sobrante o faltante.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection