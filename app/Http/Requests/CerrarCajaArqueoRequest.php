<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CerrarCajaArqueoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'efectivo_contado' => 'required|numeric|min:0',
            'tarjeta_reportada' => 'nullable|numeric|min:0',
            'observacion_cierre' => 'nullable|string|max:1000',
        ];
    }

    public function attributes(): array
    {
        return [
            'efectivo_contado' => 'efectivo contado',
            'tarjeta_reportada' => 'tarjeta reportada',
            'observacion_cierre' => 'observación de cierre',
        ];
    }
}