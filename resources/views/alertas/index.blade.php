@extends('layouts.app')

@section('title','Alertas Inteligentes')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Alertas Inteligentes</h1>

    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item active">Alertas Inteligentes</li>
    </ol>

    <div class="alert alert-info">
        <strong>Lectura del módulo:</strong>
        este centro detecta riesgos operativos en inventario, productos, caja y utilidades.
        No reemplaza la revisión humana, pero ayuda a priorizar problemas.
    </div>

    {{-- Filtros --}}
    <div class="card mb-4">
        <div class="card-header">Filtros de análisis</div>
        <div class="card-body">
            <form method="GET" action="{{ route('alertas.index') }}">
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
                        <label for="nivel" class="form-label">Nivel</label>
                        <select name="nivel" id="nivel" class="form-select">
                            <option value="TODAS" {{ $filters->nivel === 'TODAS' ? 'selected' : '' }}>Todas</option>
                            <option value="CRITICA" {{ $filters->nivel === 'CRITICA' ? 'selected' : '' }}>Críticas</option>
                            <option value="ADVERTENCIA" {{ $filters->nivel === 'ADVERTENCIA' ? 'selected' : '' }}>Advertencias</option>
                            <option value="INFORMATIVA" {{ $filters->nivel === 'INFORMATIVA' ? 'selected' : '' }}>Informativas</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label for="modulo" class="form-label">Módulo</label>
                        <select name="modulo" id="modulo" class="form-select">
                            <option value="TODOS" {{ $filters->modulo === 'TODOS' ? 'selected' : '' }}>Todos</option>
                            <option value="Inventario" {{ $filters->modulo === 'Inventario' ? 'selected' : '' }}>Inventario</option>
                            <option value="Productos" {{ $filters->modulo === 'Productos' ? 'selected' : '' }}>Productos</option>
                            <option value="Caja" {{ $filters->modulo === 'Caja' ? 'selected' : '' }}>Caja</option>
                            <option value="Utilidades" {{ $filters->modulo === 'Utilidades' ? 'selected' : '' }}>Utilidades</option>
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
            <div class="card border-dark h-100">
                <div class="card-body">
                    <div class="text-muted">Total alertas</div>
                    <h3>{{ $resumen['total'] }}</h3>
                    <small>Alertas detectadas con los filtros actuales.</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-danger h-100">
                <div class="card-body">
                    <div class="text-muted">Críticas</div>
                    <h3>{{ $resumen['criticas'] }}</h3>
                    <small>Requieren atención prioritaria.</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-warning h-100">
                <div class="card-body">
                    <div class="text-muted">Advertencias</div>
                    <h3>{{ $resumen['advertencias'] }}</h3>
                    <small>Situaciones que deben monitorearse.</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-info h-100">
                <div class="card-body">
                    <div class="text-muted">Informativas</div>
                    <h3>{{ $resumen['informativas'] }}</h3>
                    <small>Información operativa relevante.</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Resumen por módulo --}}
    <div class="card mb-4">
        <div class="card-header">Resumen por módulo</div>
        <div class="card-body">
            <div class="row g-3 text-center">
                <div class="col-md-3">
                    <div class="border rounded p-3">
                        <div class="text-muted">Inventario</div>
                        <h4>{{ $resumen['inventario'] }}</h4>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="border rounded p-3">
                        <div class="text-muted">Productos</div>
                        <h4>{{ $resumen['productos'] }}</h4>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="border rounded p-3">
                        <div class="text-muted">Caja</div>
                        <h4>{{ $resumen['caja'] }}</h4>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="border rounded p-3">
                        <div class="text-muted">Utilidades</div>
                        <h4>{{ $resumen['utilidades'] }}</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabla --}}
    <div class="card mb-4">
        <div class="card-header">Detalle de alertas</div>
        <div class="card-body table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-primary">
                    <tr>
                        <th>Nivel</th>
                        <th>Módulo</th>
                        <th>Referencia</th>
                        <th>Alerta</th>
                        <th>Recomendación</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($alertas as $alerta)
                    <tr>
                        <td>
                            <span class="badge bg-{{ $alerta['badge'] }}">
                                {{ $alerta['nivel'] }}
                            </span>
                        </td>
                        <td>{{ $alerta['modulo'] }}</td>
                        <td>{{ $alerta['referencia'] }}</td>
                        <td>
                            <strong>{{ $alerta['titulo'] }}</strong><br>
                            <span class="text-muted">{{ $alerta['mensaje'] }}</span>
                        </td>
                        <td>{{ $alerta['recomendacion'] }}</td>
                        <td>
                            @if ($alerta['url'])
                                <a href="{{ $alerta['url'] }}" class="btn btn-sm btn-primary">
                                    Revisar
                                </a>
                            @else
                                <span class="text-muted">Manual</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted">
                            No hay alertas para los filtros seleccionados.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="mt-3">
                {{ $alertas->links() }}
            </div>
        </div>
    </div>
</div>
@endsection