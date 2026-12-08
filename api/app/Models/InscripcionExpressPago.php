<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Ingreso;

class InscripcionExpressPago extends Model
{
    protected $table = 'inscripcion_express_pagos';

    protected $fillable = [
        'idInscripcionExpress',
        'idIngreso',
        'idUsuario',
        'monto',
        'idFormaPago',
        'idMetodoPago',
        'idBanco',
        'idCuenta',
        'referencia',
        'nombreCuenta',
        'fecha',
        'imagen',
        'observaciones',
        'activo',
        'eliminado',
    ];

    protected $attributes = [
        'idMetodoPago' => 2,
        'idBanco' => 0,
        'idCuenta' => 0,
        'activo' => 1,
        'eliminado' => 0,
    ];

    public function inscripcionExpress()
    {
        return $this->belongsTo(InscripcionExpress::class, 'idInscripcionExpress', 'id');
    }

    public function ingreso()
    {
        return $this->belongsTo(Ingreso::class, 'idIngreso', 'id');
    }
}
