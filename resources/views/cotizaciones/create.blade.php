@extends('layouts.app')

@section('title','Nueva cotización')

@section('content')
@php
    $simbolo = $empresa?->moneda?->simbolo ?? 'S/';
    $impuesto = (float) ($empresa?->porcentaje_impuesto ?? 18);

    $productosJson = $productos->map(function ($producto) {
        return [
            'id' => $producto->id,
            'codigo' => $producto->codigo,
            'nombre' => $producto->nombre,
            'precio' => (float) $producto->precio,
        ];
    })->values();
@endphp

<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Nueva Cotización</h1>

    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('cotizaciones.index') }}">Cotizaciones</a></li>
        <li class="breadcrumb-item active">Nueva cotización</li>
    </ol>

    <div class="alert alert-info">
        <strong>Importante:</strong>
        esta cotización no descuenta stock ni genera movimiento de caja. Los precios incluyen IGV.
    </div>

    <form method="POST" action="{{ route('cotizaciones.store') }}" id="formCotizacion">
        @csrf

        <div class="card mb-4">
            <div class="card-header">Datos generales</div>

            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="cliente_id" class="form-label">Cliente</label>
                        <select name="cliente_id" id="cliente_id" class="form-select" required>
                            <option value="">Seleccione un cliente</option>
                            @foreach ($clientes as $cliente)
                                <option value="{{ $cliente->id }}" {{ old('cliente_id') == $cliente->id ? 'selected' : '' }}>
                                    {{ $cliente->persona?->razon_social }}
                                </option>
                            @endforeach
                        </select>
                        @error('cliente_id')
                            <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>

                    <div class="col-md-3">
                        <label for="fecha_vencimiento" class="form-label">Fecha de vencimiento</label>
                        <input type="date"
                            name="fecha_vencimiento"
                            id="fecha_vencimiento"
                            class="form-control"
                            value="{{ old('fecha_vencimiento', now()->addDays(7)->format('Y-m-d')) }}">
                        @error('fecha_vencimiento')
                            <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">IGV incluido</label>
                        <input type="text"
                            class="form-control"
                            value="{{ number_format($impuesto, 2) }}%"
                            disabled>
                    </div>

                    <div class="col-12">
                        <label for="observacion" class="form-label">Observación</label>
                        <textarea name="observacion"
                            id="observacion"
                            rows="2"
                            class="form-control"
                            placeholder="Condiciones comerciales, tiempo de entrega, validez, etc.">{{ old('observacion') }}</textarea>
                        @error('observacion')
                            <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">Detalle de productos</div>

            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label for="producto_select" class="form-label">Producto</label>
                        <select id="producto_select" class="form-select">
                            <option value="">Seleccione un producto</option>
                            @foreach ($productos as $producto)
                                <option value="{{ $producto->id }}">
                                    {{ $producto->codigo }} - {{ $producto->nombre }} - {{ $simbolo }} {{ number_format((float) $producto->precio, 2) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label for="cantidad_input" class="form-label">Cantidad</label>
                        <input type="number" id="cantidad_input" class="form-control" min="1" value="1">
                    </div>

                    <div class="col-md-2">
                        <label for="precio_input" class="form-label">Precio unitario</label>
                        <input type="number" id="precio_input" class="form-control" step="0.01" min="0.01">
                    </div>

                    <div class="col-md-3">
                        <button type="button" id="btnAgregarProducto" class="btn btn-primary w-100">
                            Agregar producto
                        </button>
                    </div>
                </div>

                <hr>

                @error('producto_id')
                    <div class="alert alert-danger">{{ $message }}</div>
                @enderror

                <div class="table-responsive">
                    <table class="table table-striped align-middle" id="tablaDetalle">
                        <thead class="table-primary">
                            <tr>
                                <th>Producto</th>
                                <th class="text-end">Cantidad</th>
                                <th class="text-end">Precio final</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Base sin IGV</th>
                                <th class="text-end">IGV</th>
                                <th>Acción</th>
                            </tr>
                        </thead>

                        <tbody id="detalleBody">
                        </tbody>

                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="3" class="text-end">Total cobrado</td>
                                <td class="text-end" id="totalFinal">{{ $simbolo }} 0.00</td>
                                <td class="text-end" id="baseTotal">{{ $simbolo }} 0.00</td>
                                <td class="text-end" id="igvTotal">{{ $simbolo }} 0.00</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="alert alert-warning mb-0">
                    <strong>Nota comercial:</strong>
                    los cálculos mostrados son referenciales. La utilidad estimada se guardará en backend usando el costo histórico del Kardex.
                </div>
            </div>
        </div>

        <div class="text-end mb-4">
            <a href="{{ route('cotizaciones.index') }}" class="btn btn-secondary">
                Cancelar
            </a>

            <button type="submit" class="btn btn-success">
                Guardar cotización
            </button>
        </div>
    </form>
</div>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const productos = @json($productosJson);
    const impuesto = Number(@json($impuesto));
    const simbolo = @json($simbolo);

    const productoSelect = document.getElementById('producto_select');
    const cantidadInput = document.getElementById('cantidad_input');
    const precioInput = document.getElementById('precio_input');
    const btnAgregar = document.getElementById('btnAgregarProducto');
    const detalleBody = document.getElementById('detalleBody');

    const totalFinal = document.getElementById('totalFinal');
    const baseTotal = document.getElementById('baseTotal');
    const igvTotal = document.getElementById('igvTotal');

    let contador = 0;
    let items = [];

    function money(value) {
        return simbolo + ' ' + Number(value).toFixed(2);
    }

    function round(value) {
        return Math.round((Number(value) + Number.EPSILON) * 100) / 100;
    }

    function buscarProducto(id) {
        return productos.find(producto => Number(producto.id) === Number(id));
    }

    productoSelect.addEventListener('change', function () {
        const producto = buscarProducto(this.value);

        if (producto) {
            precioInput.value = Number(producto.precio).toFixed(2);
        } else {
            precioInput.value = '';
        }
    });

    btnAgregar.addEventListener('click', function () {
        const productoId = productoSelect.value;
        const producto = buscarProducto(productoId);
        const cantidad = Number(cantidadInput.value);
        const precio = Number(precioInput.value);

        if (!producto) {
            alert('Seleccione un producto.');
            return;
        }

        if (cantidad <= 0) {
            alert('La cantidad debe ser mayor a cero.');
            return;
        }

        if (precio <= 0) {
            alert('El precio debe ser mayor a cero.');
            return;
        }

        const totalLinea = round(cantidad * precio);
        const baseLinea = round(totalLinea / (1 + (impuesto / 100)));
        const igvLinea = round(totalLinea - baseLinea);

        const item = {
            index: contador++,
            producto_id: producto.id,
            nombre: producto.codigo + ' - ' + producto.nombre,
            cantidad: cantidad,
            precio: precio,
            total: totalLinea,
            base: baseLinea,
            igv: igvLinea
        };

        items.push(item);
        renderTabla();

        productoSelect.value = '';
        cantidadInput.value = 1;
        precioInput.value = '';
    });

    function eliminarItem(index) {
        items = items.filter(item => item.index !== index);
        renderTabla();
    }

    function renderTabla() {
        detalleBody.innerHTML = '';

        let total = 0;
        let base = 0;
        let igv = 0;

        items.forEach(item => {
            total += item.total;
            base += item.base;
            igv += item.igv;

            const tr = document.createElement('tr');

            tr.innerHTML = `
                <td>
                    ${item.nombre}
                    <input type="hidden" name="producto_id[]" value="${item.producto_id}">
                </td>
                <td class="text-end">
                    ${item.cantidad}
                    <input type="hidden" name="cantidad[]" value="${item.cantidad}">
                </td>
                <td class="text-end">
                    ${money(item.precio)}
                    <input type="hidden" name="precio_venta[]" value="${item.precio}">
                </td>
                <td class="text-end">${money(item.total)}</td>
                <td class="text-end">${money(item.base)}</td>
                <td class="text-end">${money(item.igv)}</td>
                <td>
                    <button type="button" class="btn btn-danger btn-sm" data-index="${item.index}">
                        Quitar
                    </button>
                </td>
            `;

            detalleBody.appendChild(tr);
        });

        totalFinal.textContent = money(round(total));
        baseTotal.textContent = money(round(base));
        igvTotal.textContent = money(round(igv));

        detalleBody.querySelectorAll('button[data-index]').forEach(button => {
            button.addEventListener('click', function () {
                eliminarItem(Number(this.dataset.index));
            });
        });
    }

    document.getElementById('formCotizacion').addEventListener('submit', function (event) {
        if (items.length === 0) {
            event.preventDefault();
            alert('Agregue al menos un producto a la cotización.');
        }
    });
});
</script>
@endpush