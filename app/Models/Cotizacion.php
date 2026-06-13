<?php

namespace App\Models;

use App\Enums\EstadoCotizacionEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Cotizacion extends Model
{
    use HasFactory;
    
    protected $table = 'cotizaciones';

    protected $fillable = [
        'cliente_id',
        'user_id',
        'venta_id',
        'numero',
        'fecha_emision',
        'fecha_vencimiento',
        'subtotal',
        'impuesto',
        'total',
        'estado',
        'observacion',
    ];

    protected $casts = [
        'fecha_emision' => 'datetime',
        'fecha_vencimiento' => 'date',
        'subtotal' => 'decimal:2',
        'impuesto' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }

    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(Producto::class, 'cotizacion_producto')
            ->withPivot(
                'cantidad',
                'precio_venta',
                'subtotal_venta',
                'base_imponible',
                'igv',
                'costo_unitario',
                'costo_total',
                'utilidad_estimada',
                'margen_estimado'
            )
            ->withTimestamps();
    }

    public function estaConvertida(): bool
    {
        return $this->estado === EstadoCotizacionEnum::Convertida->value;
    }

    public function puedeConvertirse(): bool
    {
        return in_array($this->estado, [
            EstadoCotizacionEnum::Emitida->value,
            EstadoCotizacionEnum::Aceptada->value,
        ], true);
    }
}