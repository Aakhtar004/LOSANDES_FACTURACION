<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class Factura extends Model implements Auditable
{
    use HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'tb_facturas';

    protected $primaryKey = 'id_factura';
    // Unless specified otherwise, I assume standard ID or id_factura?
    // Plan doesn't explicitly name the ID field in the bullet points for Factura,
    // but looking at usage context, usually standard naming.
    // Wait, Diccionario section says "tb_clientes... id_cliente".
    // I should check the SQL script or assume id_factura or id.
    // I'll stick to convention or plan guidance.
    // Plan doesn't explicitly name the ID column for Factura in the "Campos" list like it did for Usuario.
    // However, looking at the relationships, consistency suggests id_factura?
    // But let's check the relationships section: "usuario", "cliente".
    // I'll check the SQL script via read_file to be sure about the PK.

    // Fillable based on plan
    protected $fillable = [
        'id_usuario_creador',
        'id_cliente',
        'mic_referencia',
        'nro_ingreso',
        'fecha_emision',
        // Costos Ingreso
        'costo_ing_balanza',
        'costo_ing_zofra',
        'costo_ing_formato',
        'costo_ing_descarga',
        'costo_ing_hora_extra',
        'costo_ing_tramite',
        'costo_ing_tarja',
        'costo_ing_almacenaje',
        // Costos Salida
        'costo_sal_balanza',
        'costo_sal_zofra',
        'costo_sal_formato',
        'costo_sal_carga',
        'costo_sal_hora_extra',
        'costo_sal_tramite',
        'cant_bulto',
        'almacenaje_modo_compartido',
        'nota',
        // Sistema
        'monto_total_calculado',
        'estado_sunat',
        'estado_sistema',
        'estado_factura',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_creador', 'id_usuario');
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    /**
     * Relación: Una factura tiene muchos registros de almacenaje mensual
     */
    public function almacenajes()
    {
        return $this->hasMany(FacturaAlmacenaje::class, 'id_factura', 'id_factura');
    }

    public function salidas()
    {
        return $this->hasMany(FacturaSalida::class, 'id_factura', 'id_factura')->orderBy('nro_salida');
    }

    public function pagos()
    {
        return $this->hasMany(FacturaPago::class, 'id_factura', 'id_factura')->orderBy('fecha');
    }

    protected static function booted()
    {
        static::creating(function ($factura) {
            $factura->calcularTotal();
            // Solo auto-calcular estado si no se establecio uno explicitamente
            if (empty($factura->estado_factura)) {
                $factura->calcularEstadoFactura();
            }
        });

        static::updating(function ($factura) {
            $factura->calcularTotal();
            // Auto-recalcular SOLO si no fue enviado manualmente desde el form
            // El controlador pone 'auto_estado' en true cuando no hay override del usuario
            if ($factura->getOption('auto_estado', false)) {
                $factura->calcularEstadoFactura();
            }
        });
    }

    /** Opción temporal para pasar flags entre controlador y modelo */
    protected array $options = [];
    public function setOption(string $key, $value): void { $this->options[$key] = $value; }
    public function getOption(string $key, $default = null) { return $this->options[$key] ?? $default; }

    protected $casts = [
        'estado_sistema' => 'boolean',
        'almacenaje_modo_compartido' => 'boolean',
    ];

    public function calcularTotal()
    {
        // Total de almacenajes desde la tabla relacionada (usando monto_base en PEN)
        $totalAlmacenaje = $this->almacenajes()->sum('monto_base');
        $this->costo_ing_almacenaje = $totalAlmacenaje;

        // Total de salidas desde la nueva tabla tb_facturas_salida
        $totalSalidas = 0;
        foreach ($this->salidas as $salida) {
            $totalSalidas += $salida->subtotal;
        }
        // Fallback a campos legacy si no hay salidas nuevas
        if ($totalSalidas == 0) {
            $totalSalidas = (float)$this->costo_sal_balanza
                          + (float)$this->costo_sal_zofra
                          + (float)$this->costo_sal_formato
                          + (float)$this->costo_sal_carga
                          + (float)$this->costo_sal_hora_extra
                          + (float)$this->costo_sal_tramite;
        }

        $costos = [
            $this->costo_ing_balanza,
            $this->costo_ing_zofra,
            $this->costo_ing_formato,
            $this->costo_ing_descarga,
            $this->costo_ing_hora_extra,
            $this->costo_ing_tramite,
            $this->costo_ing_tarja,
            $this->costo_ing_almacenaje,
        ];

        $this->monto_total_calculado = collect($costos)->sum() + $totalSalidas;
    }

    /**
     * Calcula el estado de la factura según salidas y pagos.
     * Reglas:
     *   Sin salidas, sin pagos          → PENDIENTE
     *   Sin salidas, con pagos          → PAGADO
     *   Con salidas, saldo > 0          → ADEUDADO
     *   Con salidas, saldo <= 0         → CANCELADO
     *
     * El saldo = monto_total_calculado - suma de monto_pen de pagos.
     * Compatible con BD legacy: si no existe tb_facturas_pagos la excepción se captura.
     */
    public function calcularEstadoFactura(): void
    {
        try {
            $tieneSalidas = $this->salidas()->exists();
            $totalPagadoPen = $this->pagos()->get()->sum(
                fn($p) => $p->monto_pen
            );
            $saldo = (float)$this->monto_total_calculado - $totalPagadoPen;

            if ($tieneSalidas) {
                $this->estado_factura = $saldo <= 0 ? 'CANCELADO' : 'ADEUDADO';
            } else {
                $this->estado_factura = $totalPagadoPen > 0 ? 'PAGADO' : 'PENDIENTE';
            }
        } catch (\Throwable $e) {
            // BD legacy sin tabla de pagos: no modificar el estado
        }
    }
}
