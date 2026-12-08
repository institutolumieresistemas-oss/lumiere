<?php

use Illuminate\Database\Migrations\Migration;

class SeedInscripcionExpressMenuOption extends Migration
{
    public function up()
    {
        $inscripcionesOpcion = \App\Opcione::where(function ($q) {
                $q->where('ruta', '=', 'inscripciones')
                  ->orWhere('ruta', '=', '/inscripciones')
                  ->orWhere('ruta', '=', '/admin/inscripciones');
            })
            ->where('eliminado', '=', 0)
            ->first();

        if (!$inscripcionesOpcion) {
            $inscripcionesOpcion = \App\Opcione::where('ruta', 'like', '%inscripciones%')
                ->where('ruta', 'not like', '%preinscripciones%')
                ->where('ruta', 'not like', '%Ventas%')
                ->where('eliminado', '=', 0)
                ->first();
        }

        $modulo = \App\Modulo::where('nombre', 'like', '%Administrativo%')
            ->orWhere('nombre', 'like', '%Administrador%')
            ->first();

        $idModulo = null;
        if ($inscripcionesOpcion && $inscripcionesOpcion->idModulo) {
            $idModulo = $inscripcionesOpcion->idModulo;
        } elseif ($modulo) {
            $idModulo = $modulo->id;
        }

        $rutaExpress = 'inscripcionExpress';
        if ($inscripcionesOpcion) {
            if (strpos($inscripcionesOpcion->ruta, '/admin/') !== false) {
                $rutaExpress = '/admin/inscripcionExpress';
            } elseif (substr($inscripcionesOpcion->ruta, 0, 1) === '/') {
                $rutaExpress = '/inscripcionExpress';
            }
        }

        if ($idModulo) {
            $opcion = \App\Opcione::where('ruta', 'like', '%inscripcionExpress%')->first();
            if (!$opcion) {
                $opcion = \App\Opcione::create([
                    'nombre' => 'Inscripción Express',
                    'icono' => 'fas fa-bolt',
                    'color' => 'bg-gradient-success',
                    'ruta' => $rutaExpress,
                    'idModulo' => $idModulo,
                    'activo' => 1,
                    'eliminado' => 0,
                ]);
            } else {
                $opcion->nombre = 'Inscripción Express';
                $opcion->icono = 'fas fa-bolt';
                $opcion->ruta = $rutaExpress;
                $opcion->idModulo = $idModulo;
                $opcion->activo = 1;
                $opcion->eliminado = 0;
                $opcion->save();
            }

            if ($inscripcionesOpcion) {
                $tiposConAcceso = \App\Opcionespermiso::where('idOpcion', '=', $inscripcionesOpcion->id)
                    ->pluck('idTipoUsuario');

                foreach ($tiposConAcceso as $tipoId) {
                    \App\Opcionespermiso::firstOrCreate([
                        'idOpcion' => $opcion->id,
                        'idTipoUsuario' => $tipoId,
                    ]);
                    \App\Modulospermiso::firstOrCreate([
                        'idModulo' => $idModulo,
                        'idTipoUsuario' => $tipoId,
                    ]);
                }
            } else {
                \App\Opcionespermiso::firstOrCreate([
                    'idOpcion' => $opcion->id,
                    'idTipoUsuario' => 1,
                ]);
                \App\Modulospermiso::firstOrCreate([
                    'idModulo' => $idModulo,
                    'idTipoUsuario' => 1,
                ]);
            }
        }
    }

    public function down()
    {
        $opcion = \App\Opcione::where('ruta', 'like', '%inscripcionExpress%')->first();
        if ($opcion) {
            \App\Opcionespermiso::where('idOpcion', '=', $opcion->id)->delete();
            $opcion->delete();
        }
    }
}
