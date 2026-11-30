<?php

namespace App\Models;

use App\Enums\Rol;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Cuenta de acceso (tabla usuario). Solo se usa para la autenticación de Laravel:
 * el resto del acceso a datos va por los repositorios con SQL.
 *
 * La lectura de esta tabla la hace app_web sin rol (04_roles.sql le da SELECT),
 * por eso Laravel puede validar la sesión antes de tomar el rol.
 */
class Usuario extends Authenticatable
{
    protected $table = 'usuario';

    protected $primaryKey = 'id_usuario';

    public $timestamps = false;

    protected $hidden = ['clave_hash'];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['activo' => 'boolean', 'id_empleado' => 'integer'];
    }

    public function getAuthPassword(): string
    {
        return $this->clave_hash;
    }

    public function getAuthPasswordName(): string
    {
        return 'clave_hash';
    }

    /** La tabla no tiene columna "remember_token". */
    public function getRememberTokenName(): string
    {
        return '';
    }

    public function rolEnum(): Rol
    {
        return Rol::from($this->rol);
    }
}
