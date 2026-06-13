<?php

namespace App\DTOs\Alerta;

use Carbon\Carbon;
use Illuminate\Http\Request;

class AlertaFilterDTO
{
    public function __construct(
        public readonly string $fechaInicio,
        public readonly string $fechaFin,
        public readonly string $nivel,
        public readonly string $modulo,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            fechaInicio: $request->filled('fecha_inicio')
                ? $request->input('fecha_inicio')
                : now()->startOfMonth()->format('Y-m-d'),

            fechaFin: $request->filled('fecha_fin')
                ? $request->input('fecha_fin')
                : now()->format('Y-m-d'),

            nivel: $request->input('nivel', 'TODAS'),

            modulo: $request->input('modulo', 'TODOS'),
        );
    }

    public function desde(): string
    {
        return Carbon::parse($this->fechaInicio)->startOfDay()->toDateTimeString();
    }

    public function hasta(): string
    {
        return Carbon::parse($this->fechaFin)->endOfDay()->toDateTimeString();
    }
}