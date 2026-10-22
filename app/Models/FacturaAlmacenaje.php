<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FacturaAlmacenaje extends Model
{
    use HasFactory;

    protected $table = 'tb_facturas_almacenaje';
    protected $primaryKey = 'id_almacenaje';

    protected $fillable = [
        'id_factura',
        'fecha_inicio',
        'fecha_fin',
        'moneda',
        'tipo_cambio',
        'monto_original',
        'monto_base',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'tipo_cambio' => 'decimal:4',
        'monto_original' => 'decimal:2',
        'monto_base' => 'decimal:2',
    ];

    /**
     * Relación: Un almacenaje pertenece a una factura
     */
    public function factura()
    {
        return $this->belongsTo(Factura::class, 'id_factura', 'id_factura');
    }
}
