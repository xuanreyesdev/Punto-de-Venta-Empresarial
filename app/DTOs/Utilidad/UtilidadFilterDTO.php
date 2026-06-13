<?php

namespace App\DTOs\Utilidad;

use Carbon\Carbon;
use Illuminate\Http\Request;

class UtilidadFilterDTO
{
    public function __construct(
        public readonly string $fechaInicio,
        public readonly string $fechaFin,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $fechaInicio = $request->filled('fecha_inicio')
            ? $request->input('fecha_inicio')
            : now()->startOfMonth()->format('Y-m-d');

        $fechaFin = $request->filled('fecha_fin')
            ? $request->input('fecha_fin')
            : now()->format('Y-m-d');

        return new self($fechaInicio, $fechaFin);
    }

    public function desde(): string
    {
        return Carbon::parse($this->fechaInicio)->startOfDay()->toDateTimeString();
    }

    public function hasta(): string
    {
        return Carbon::parse($this->fechaFin)->endOfDay()->toDateTimeString();
    }

    public function toArray(): array
    {
        return [
            'fecha_inicio' => $this->fechaInicio,
            'fecha_fin' => $this->fechaFin,
        ];
    }
}