<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FacturaAuditoria extends Model
{
    protected $table = 'tb_facturas_auditoria';
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['antes'=>'array','despues'=>'array','created_at'=>'datetime'];
    public function factura() { return $this->belongsTo(Factura::class, 'id_factura', 'id_factura')->withTrashed(); }
    public function detalles() { return $this->hasMany(FacturaAuditoriaDetalle::class, 'id_auditoria', 'id'); }
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('El historial es de solo lectura.'));
        static::deleting(fn () => throw new \LogicException('El historial es de solo lectura.'));
    }
}
