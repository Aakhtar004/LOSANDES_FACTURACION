<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FacturaAuditoriaDetalle extends Model
{
    protected $table = 'tb_facturas_auditoria_detalle';
    protected $primaryKey = 'id_detalle';
    public $timestamps = false;

    protected $guarded = ['id_detalle'];

    protected $casts = [
        'valor_anterior' => 'json',
        'valor_nuevo' => 'json',
        'diferencia_monto' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    public function auditoria()
    {
        return $this->belongsTo(FacturaAuditoria::class, 'id_auditoria', 'id');
    }
}
