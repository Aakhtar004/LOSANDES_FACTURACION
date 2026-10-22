<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FacturaPago extends Model
{
    protected $table = 'tb_facturas_pagos';
    protected $primaryKey = 'id_pago';

    protected $fillable = [
        'id_factura',
        'monto',
        'fecha',
        'moneda',
        'tipo_cambio',
        'notas',
    ];

    protected $casts = [
        'fecha'       => 'date',
        'monto'       => 'float',
        'tipo_cambio' => 'float',
    ];

    public function factura()
    {
        return $this->belongsTo(Factura::class, 'id_factura', 'id_factura');
    }

    /**
     * Monto equivalente en PEN.
     * Usa la columna GENERATED de la BD si existe; si no, calcula en PHP.
     */
    public function getMontoPenAttribute(): float
    {
        // Si la BD soporta la columna generada, ya viene en el modelo
        if (isset($this->attributes['monto_pen'])) {
            return (float) $this->attributes['monto_pen'];
        }
        // Fallback PHP para compatibilidad con BD legacy
        return $this->moneda === 'USD'
            ? ($this->monto * $this->tipo_cambio)
            : (float) $this->monto;
    }
}
