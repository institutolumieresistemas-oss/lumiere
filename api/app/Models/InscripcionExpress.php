<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InscripcionExpress extends Model
{
    protected $table = 'inscripciones_express';

    protected $fillable = [
        'nombre',
        'celular',
        'tipoContacto',
        'idCalendario',
        'idNivel',
        'idSucursal',
        'idUsuario',
        'observaciones',
        'estatus',
        'idFicha',
        'completadaPor',
        'completadaEn',
        'activo',
        'eliminado',
    ];

    protected $attributes = [
        'tipoContacto' => 'alumno',
        'estatus' => 'pendiente',
        'activo' => 1,
        'eliminado' => 0,
    ];

    public function pagos()
    {
        return $this->hasMany(InscripcionExpressPago::class, 'idInscripcionExpress', 'id')
            ->where('eliminado', 0)
            ->orderBy('id', 'asc');
    }
}
