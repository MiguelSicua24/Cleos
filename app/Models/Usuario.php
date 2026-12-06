<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    use HasApiTokens;
    protected $table = 'usuario';
    protected $primaryKey = 'id_usuario';
    public $timestamps = false;

    protected $fillable = [
        'nombre', 'correo', 'contrasena', 'telefono',
        'tipo_documento', 'numero_documento',
    ];

    protected $hidden = ['contrasena'];

    // Laravel espera "password"; en Cleos la columna se llama "contrasena".
    public function getAuthPassword(): string
    {
        return $this->contrasena;
    }

    // La tabla no tiene remember_token, así que se desactiva.
    public function getRememberTokenName(): string
    {
        return '';
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'usuario_rol', 'id_usuario', 'id_rol');
    }

    public function tieneRol(string ...$nombres): bool
    {
        return $this->roles->pluck('nombre')->intersect($nombres)->isNotEmpty();
    }

    public function local(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(LocalVirtual::class, 'id_emprendedor', 'id_usuario');
    }
}