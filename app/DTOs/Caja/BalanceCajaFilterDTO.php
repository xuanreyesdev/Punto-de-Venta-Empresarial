<?php

namespace App\DTOs\Caja;

use Carbon\Carbon;
use Illuminate\Http\Request;

class BalanceCajaFilterDTO
{
    public function __construct(
        public readonly string $fechaInicio,
        public readonly string $fechaFin,
        public readonly string $estado,
        public readonly ?int $userId,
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

            estado: $request->input('estado', 'TODAS'),

            userId: $request->filled('user_id')
                ? (int) $request->input('user_id')
                : null,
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