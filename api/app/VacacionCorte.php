<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class VacacionCorte extends Model
{
    protected $table = 'vacaciones_cortes';

    protected $fillable = [
        'idEmpleado',
        'fechaCorte',
        'diasPendientes',
        'observaciones',
        'idUsuario',
        'realizadoPor',
        'activo',
        'eliminado'
    ];

    public function empleado()
    {
        return $this->belongsTo(Empleado::class, 'idEmpleado');
    }
}
