<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cotización {{ $cotizacion->numero }}</title>

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #222;
        }

        .header {
            width: 100%;
            margin-bottom: 20px;
        }

        .empresa {
            width: 55%;
            float: left;
        }

        .documento {
            width: 40%;
            float: right;
            border: 1px solid #222;
            text-align: center;
            padding: 12px;
        }

        .clear {
            clear: both;
        }

        h1, h2, h3, p {
            margin: 0;
            padding: 0;
        }

        .titulo-documento {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .numero {
            font-size: 16px;
            font-weight: bold;
        }

        .section {
            margin-top: 16px;
            margin-bottom: 12px;
        }

        .section-title {
            background: #f0f0f0;
            border: 1px solid #ddd;
            padding: 6px;
            font-weight: bold;
        }

        .box {
            border: 1px solid #ddd;
            padding: 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #e9ecef;
            border: 1px solid #ccc;
            padding: 6px;
            font-size: 11px;
        }

        td {
            border: 1px solid #ddd;
            padding: 6px;
            vertical-align: top;
        }

        .text-end {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .totales {
            width: 40%;
            float: right;
            margin-top: 12px;
        }

        .nota {
            margin-top: 30px;
            font-size: 11px;
            color: #555;
        }

        .footer {
            position: fixed;
            bottom: 20px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 10px;
            color: #777;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border: 1px solid #222;
            font-weight: bold;
        }
    </style>
</head>
<body>
@php
    $simbolo = $empresa?->moneda?->simbolo ?? 'S/';
    $money = fn($value) => number_format((float) $value, 2);
@endphp

<div class="header">
    <div class="empresa">
        <h2>{{ $empresa?->nombre ?? 'Empresa' }}</h2>
        <p><strong>RUC:</strong> {{ $empresa?->ruc ?? '-' }}</p>
        <p><strong>Dirección:</strong> {{ $empresa?->direccion ?? '-' }}</p>
        <p><strong>Propietario:</strong> {{ $empresa?->propietario ?? '-' }}</p>
    </div>

    <div class="documento">
        <div class="titulo-documento">COTIZACIÓN</div>
        <div class="numero">{{ $cotizacion->numero }}</div>
        <p>Estado: <span class="badge">{{ $cotizacion->estado }}</span></p>
    </div>

    <div class="clear"></div>
</div>

<div class="section">
    <div class="section-title">Datos de la cotización</div>
    <div class="box">
        <table>
            <tr>
                <td><strong>Fecha emisión:</strong></td>
                <td>{{ $cotizacion->fecha_emision?->format('d/m/Y H:i') }}</td>
                <td><strong>Vencimiento:</strong></td>
                <td>{{ $cotizacion->fecha_vencimiento?->format('d/m/Y') ?? '-' }}</td>
            </tr>
            <tr>
                <td><strong>Cliente:</strong></td>
                <td colspan="3">{{ $cotizacion->cliente?->persona?->razon_social ?? '-' }}</td>
            </tr>
            <tr>
                <td><strong>Documento:</strong></td>
                <td>
                    {{ $cotizacion->cliente?->persona?->documento?->nombre ?? '-' }}
                    {{ $cotizacion->cliente?->persona?->numero_documento ?? '' }}
                </td>
                <td><strong>Vendedor:</strong></td>
                <td>{{ $cotizacion->usuario?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td><strong>Dirección:</strong></td>
                <td colspan="3">{{ $cotizacion->cliente?->persona?->direccion ?? '-' }}</td>
            </tr>
        </table>
    </div>
</div>

<div class="section">
    <div class="section-title">Detalle de productos</div>

    <table>
        <thead>
            <tr>
                <th style="width: 12%;">Código</th>
                <th>Producto</th>
                <th style="width: 8%;">Cant.</th>
                <th style="width: 14%;">Precio final</th>
                <th style="width: 14%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($cotizacion->productos as $producto)
            <tr>
                <td>{{ $producto->codigo }}</td>
                <td>{{ $producto->nombre }}</td>
                <td class="text-center">{{ $producto->pivot->cantidad }}</td>
                <td class="text-end">{{ $simbolo }} {{ $money($producto->pivot->precio_venta) }}</td>
                <td class="text-end">{{ $simbolo }} {{ $money($producto->pivot->subtotal_venta) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="totales">
    <table>
        <tr>
            <td><strong>Base imponible</strong></td>
            <td class="text-end">{{ $simbolo }} {{ $money($cotizacion->subtotal) }}</td>
        </tr>
        <tr>
            <td><strong>IGV incluido</strong></td>
            <td class="text-end">{{ $simbolo }} {{ $money($cotizacion->impuesto) }}</td>
        </tr>
        <tr>
            <td><strong>Total cotizado</strong></td>
            <td class="text-end"><strong>{{ $simbolo }} {{ $money($cotizacion->total) }}</strong></td>
        </tr>
    </table>
</div>

<div class="clear"></div>

@if ($cotizacion->observacion)
<div class="section">
    <div class="section-title">Observaciones</div>
    <div class="box">
        {{ $cotizacion->observacion }}
    </div>
</div>
@endif

<div class="nota">
    <p>
        Los precios indicados incluyen IGV. Esta cotización no representa venta confirmada,
        no descuenta inventario y no genera movimiento de caja hasta su conversión a venta.
    </p>
</div>

<div class="footer">
    Documento generado por el sistema - {{ now()->format('d/m/Y H:i') }}
</div>

</body>
</html>