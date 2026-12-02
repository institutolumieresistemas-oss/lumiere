<?php

namespace App;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Laravel\Lumen\Auth\Authorizable;

class Transferencia extends Model implements AuthenticatableContract, AuthorizableContract
{
    use Authenticatable, Authorizable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'updated_at',
        'created_at',
        'idSucursalSalida',
        'idSucursalEntrada',
        'monto',
        'id',
        'aceptado',
        'observaciones',
        'idCalendario',
        'idEgreso',
        'eliminado',
        'activo',
        'idUsuarioCreo',
        'idUsuarioAcepto',
        'idNivel',
        'idIngreso'
    ];

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = [
        'sucursalEntrada',
        'sucursalSalida',
        'calendarioSeleccionado',
        'usuarioCreo',
        'usuarioAcepto',
        'nivelSeleccionado',
        'ingresoSeleccionado',
        'egresoSeleccionado'
    ];

    /**
     * Appends
     *
     * @var array
     */
    protected $appends = [
        'entrada',
        'salida',
        'calendario',
        'creo',
        'acepto',
        'nivel',
        'formato',
        'bg',
        'date'
    ];

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    public function sucursalEntrada()
    {
        return $this->belongsTo(Sucursale::class, 'idSucursalEntrada');
    }

    public function sucursalSalida()
    {
        return $this->belongsTo(Sucursale::class, 'idSucursalSalida');
    }

    public function calendarioSeleccionado()
    {
        return $this->belongsTo(Calendario::class, 'idCalendario');
    }

    public function usuarioCreo()
    {
        return $this->belongsTo(Usuario::class, 'idUsuarioCreo');
    }

    public function usuarioAcepto()
    {
        return $this->belongsTo(Usuario::class, 'idUsuarioAcepto');
    }

    public function nivelSeleccionado()
    {
        return $this->belongsTo(Nivele::class, 'idNivel');
    }

    public function ingresoSeleccionado()
    {
        return $this->belongsTo(Ingreso::class, 'idIngreso');
    }

    public function egresoSeleccionado()
    {
        return $this->belongsTo(Egreso::class, 'idEgreso');
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    public function getEntradaAttribute()
    {
        if (array_key_exists('entrada', $this->attributes)) {
            return $this->attributes['entrada'];
        }
        return $this->idSucursalEntrada
            ? DB::table('sucursales')->where('id', '=', $this->idSucursalEntrada)->value('nombre')
            : null;
    }

    public function getSalidaAttribute()
    {
        if (array_key_exists('salida', $this->attributes)) {
            return $this->attributes['salida'];
        }
        return $this->idSucursalSalida
            ? DB::table('sucursales')->where('id', '=', $this->idSucursalSalida)->value('nombre')
            : null;
    }

    public function getCalendarioAttribute()
    {
        if (array_key_exists('calendario', $this->attributes)) {
            return $this->attributes['calendario'];
        }
        return $this->idCalendario
            ? DB::table('calendarios')->where('id', '=', $this->idCalendario)->value('nombre')
            : null;
    }

    public function getCreoAttribute()
    {
        if (array_key_exists('creo', $this->attributes)) {
            return $this->attributes['creo'];
        }
        if (!$this->idUsuarioCreo) {
            return null;
        }
        $registro = DB::table('usuarios')
            ->leftJoin('empleados', 'usuarios.idEmpleado', '=', 'empleados.id')
            ->where('usuarios.id', '=', $this->idUsuarioCreo)
            ->select(DB::raw('COALESCE(empleados.nombre, usuarios.usuario) as nombre'))
            ->first();
        return $registro ? $registro->nombre : null;
    }

    public function getAceptoAttribute()
    {
        if (array_key_exists('acepto', $this->attributes)) {
            return $this->attributes['acepto'];
        }
        if (!$this->idUsuarioAcepto) {
            return null;
        }
        $registro = DB::table('usuarios')
            ->leftJoin('empleados', 'usuarios.idEmpleado', '=', 'empleados.id')
            ->where('usuarios.id', '=', $this->idUsuarioAcepto)
            ->select(DB::raw('COALESCE(empleados.nombre, usuarios.usuario) as nombre'))
            ->first();
        return $registro ? $registro->nombre : null;
    }

    public function getNivelAttribute()
    {
        if (array_key_exists('nivel', $this->attributes)) {
            return $this->attributes['nivel'];
        }
        return $this->idNivel
            ? DB::table('niveles')->where('id', '=', $this->idNivel)->value('nombre')
            : null;
    }

    public function getFormatoAttribute()
    {
        if (array_key_exists('formato', $this->attributes)) {
            return $this->attributes['formato'];
        }
        return '$' . number_format(floatval($this->monto), 2, '.', ',');
    }

    public function getBgAttribute()
    {
        if (array_key_exists('bg', $this->attributes) && $this->attributes['bg'] !== null) {
            return $this->attributes['bg'];
        }
        $aceptado = intval($this->aceptado);
        $inactivo = isset($this->attributes['activo']) && $this->attributes['activo'] !== null && intval($this->attributes['activo']) === 0;
        $eliminado = isset($this->attributes['eliminado']) && intval($this->attributes['eliminado']) === 1;

        if ($aceptado === 2 || $inactivo || $eliminado) {
            return 'bg-rojo';
        }
        if ($aceptado === 1) {
            return 'bg-verde';
        }
        return 'bg-amarillo';
    }

    public function getDateAttribute()
    {
        if (array_key_exists('date', $this->attributes)) {
            return $this->attributes['date'];
        }
        return $this->created_at
            ? date('d/m/Y H:i:s', strtotime($this->created_at))
            : null;
    }
}