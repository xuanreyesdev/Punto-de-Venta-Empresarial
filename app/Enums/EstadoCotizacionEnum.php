<?php

namespace App\Enums;

enum EstadoCotizacionEnum: string
{
    case Borrador = 'BORRADOR';
    case Emitida = 'EMITIDA';
    case Aceptada = 'ACEPTADA';
    case Rechazada = 'RECHAZADA';
    case Vencida = 'VENCIDA';
    case Convertida = 'CONVERTIDA';
}