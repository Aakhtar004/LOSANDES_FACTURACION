<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuracion extends Model
{
    protected $table = 'tb_configuracion';
    protected $primaryKey = 'id_config';
    public $timestamps = false;

    protected $fillable = ['llave', 'valor', 'updated_at'];

    /**
     * Obtiene el valor de una clave de configuración.
     */
    public static function get(string $llave): ?string
    {
        return static::where('llave', $llave)->value('valor');
    }

    /**
     * Guarda o actualiza una clave de configuración.
     */
    public static function set(string $llave, string $valor): void
    {
        static::updateOrCreate(
            ['llave' => $llave],
            ['valor' => $valor, 'updated_at' => now()]
        );
    }
}
