<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FacturaSalida extends Model
{
    protected $table = 'tb_facturas_salida';
    protected $primaryKey = 'id_salida';

    protected $fillable = [
        'id_factura',
        'nro_salida',
        'costo_sal_rampa',
        'costo_sal_montacarga',
        'costo_sal_balanza',
        'costo_sal_zofra',
        'costo_sal_formato',
        'costo_sal_carga',
        'costo_sal_hora_extra',
        'costo_sal_tramite',
    ];

    protected $casts = [
        'costo_sal_rampa' => 'decimal:2',
        'costo_sal_montacarga' => 'decimal:2',
        'costo_sal_balanza'    => 'decimal:2',
        'costo_sal_zofra'      => 'decimal:2',
        'costo_sal_formato'    => 'decimal:2',
        'costo_sal_carga'      => 'decimal:2',
        'costo_sal_hora_extra' => 'decimal:2',
        'costo_sal_tramite'    => 'decimal:2',
    ];

    /**
     * Subtotal calculado en PHP (compatible con o sin columna GENERATED en BD).
     */
    public function getSubtotalAttribute(): float
    {
        return (float) $this->costo_sal_balanza
             + (float) $this->costo_sal_zofra
             + (float) $this->costo_sal_formato
             + (float) $this->costo_sal_carga
             + (float) $this->costo_sal_hora_extra
             + (float) $this->costo_sal_tramite
             + (float) $this->costo_sal_rampa
             + (float) $this->costo_sal_montacarga;
    }

    public function factura()
    {
        return $this->belongsTo(Factura::class, 'id_factura', 'id_factura');
    }
}
