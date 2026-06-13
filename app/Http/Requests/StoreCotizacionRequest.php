<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCotizacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cliente_id' => 'required|exists:clientes,id',
            'fecha_vencimiento' => 'nullable|date|after_or_equal:today',
            'observacion' => 'nullable|string|max:1000',

            'producto_id' => 'required|array|min:1',
            'producto_id.*' => 'required|exists:productos,id',

            'cantidad' => 'required|array|min:1',
            'cantidad.*' => 'required|integer|min:1',

            'precio_venta' => 'required|array|min:1',
            'precio_venta.*' => 'required|numeric|min:0.01',
        ];
    }

    public function attributes(): array
    {
        return [
            'cliente_id' => 'cliente',
            'fecha_vencimiento' => 'fecha de vencimiento',
            'observacion' => 'observación',
            'producto_id' => 'productos',
            'producto_id.*' => 'producto',
            'cantidad' => 'cantidades',
            'cantidad.*' => 'cantidad',
            'precio_venta' => 'precios de venta',
            'precio_venta.*' => 'precio de venta',
        ];
    }
}