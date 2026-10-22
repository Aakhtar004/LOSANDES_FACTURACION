<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Cliente extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'tb_clientes';

    protected $primaryKey = 'id_cliente';

    protected $fillable = [
        'nombre_cliente',
        'ruc_cliente',
        'estado',
    ];
}
