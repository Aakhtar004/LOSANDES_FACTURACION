<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Permission\Traits\HasRoles;

class Usuario extends Authenticatable implements Auditable
{
    use HasFactory, HasRoles, Notifiable;
    use \OwenIt\Auditing\Auditable;

    protected static function newFactory() { return \Database\Factories\UserFactory::new(); }

    protected $table = 'tb_usuarios';

    protected $primaryKey = 'id_usuario';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nombre',
        'name', // Permitir temporalmente para compatibilidad
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Accessor para compatibilidad con 'name'
     */
    public function getNameAttribute()
    {
        return $this->nombre;
    }

    /**
     * Mutator para compatibilidad con 'name'
     */
    public function setNameAttribute($value)
    {
        $this->attributes['nombre'] = $value;
    }
}
