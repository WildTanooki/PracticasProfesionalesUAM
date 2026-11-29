<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Usuario extends Authenticatable
{
    use HasFactory;

    protected $table = 'usuarios';

    protected $primaryKey = 'credencial';

    public $incrementing = false;
    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'credencial',
        'nombre',
        'apellido',
        'telefono',
        'correo',
        'contrasena',
        'rol',
        'estado',
    ];

    protected $hidden = [
        'contrasena',
    ];

    protected function casts(): array
    {
        return [
            'contrasena' => 'hashed',
        ];
    }

    /**
     * Estado de una cuenta creada con contraseña temporal. Se usa la
     * columna "estado" que ya existe, sin modificar la tabla: al cambiar
     * la contraseña, la cuenta vuelve a quedar "Activo".
     */
    public const ESTADO_TEMPORAL = 'Temporal';

    public const ESTADO_ACTIVO = 'Activo';

    /**
     * true mientras la cuenta tenga una contraseña temporal.
     */
    protected function debeCambiarContrasena(): Attribute
    {
        return Attribute::make(
            get: fn ($valor, array $atributos) =>
                ($atributos['estado'] ?? null) === self::ESTADO_TEMPORAL,
            set: fn (bool $valor) => [
                'estado' => $valor ? self::ESTADO_TEMPORAL : self::ESTADO_ACTIVO,
            ],
        );
    }

    public function getAuthPassword(): string
    {
        return $this->contrasena;
    }

    public function estudiante(): HasOne
    {
        return $this->hasOne(
            Estudiante::class,
            'credencial',
            'credencial'
        );
    }

    public function tutor(): HasOne
    {
        return $this->hasOne(
            Tutor::class,
            'credencial',
            'credencial'
        );
    }

    public function coordinacion(): HasOne
    {
        return $this->hasOne(
            CoordinacionAcademica::class,
            'credencial',
            'credencial'
        );
    }
}
