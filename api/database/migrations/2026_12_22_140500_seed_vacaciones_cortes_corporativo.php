<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SeedVacacionesCortesCorporativo extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('vacaciones_cortes') || !Schema::hasTable('empleados')) {
            return;
        }

        // Corregir fecha de ingreso de Hugo Alberto Perez Carbajal (ID 3) segun Excel SI00311
        DB::table('empleados')
            ->where('id', 3)
            ->where('nombre', 'like', '%HUGO ALBERTO PEREZ CARBAJAL%')
            ->update(['fechaIngreso' => '2021-03-01']);

        // Cortes iniciales de Corporativo (solo empleados activos con expediente en Excel)
        $cortes = [
            [3,   '2026-03-01', 2,  'Corte inicial desde Excel (SI00311 - Periodo 5)'],
            [19,  '2026-01-09', 0,  'Corte inicial desde Excel (VE00292 - Periodo 6)'],
            [22,  '2026-09-06', 14, 'Corte inicial desde Excel (PU00026 - Periodo 11)'],
            [23,  '2026-03-24', 2,  'Corte inicial desde Excel (MA00110 - Periodo 9)'],
            [42,  '2026-05-18', 0,  'Corte inicial desde Excel (VE00206 - Periodo 5, saldo en 0)'],
            [138, '2026-08-16', 6,  'Corte inicial desde Excel (DI00340 - Periodo 4)'],
            [178, '2026-03-02', 2,  'Corte inicial desde Excel (AD00351 - Periodo 3)'],
            [225, '2025-09-19', 4,  'Corte inicial desde Excel (AD00363 - Periodo 2)'],
            [231, '2026-11-28', 13, 'Corte inicial desde Excel (AD00365 - Periodo 3)'],
        ];

        $now = date('Y-m-d H:i:s');
        foreach ($cortes as [$idEmp, $fechaCorte, $diasPendientes, $obs]) {
            $empExiste = DB::table('empleados')->where('id', $idEmp)->exists();
            if (!$empExiste) {
                continue;
            }

            $yaExiste = DB::table('vacaciones_cortes')
                ->where('idEmpleado', $idEmp)
                ->where('fechaCorte', $fechaCorte)
                ->where('eliminado', 0)
                ->exists();

            if (!$yaExiste) {
                DB::table('vacaciones_cortes')->insert([
                    'idEmpleado'     => $idEmp,
                    'fechaCorte'     => $fechaCorte,
                    'diasPendientes' => $diasPendientes,
                    'observaciones'  => $obs,
                    'idUsuario'      => null,
                    'realizadoPor'   => 'Carga Inicial Excel (Corporativo)',
                    'activo'         => 1,
                    'eliminado'      => 0,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('vacaciones_cortes')) {
            DB::table('vacaciones_cortes')
                ->where('realizadoPor', 'Carga Inicial Excel (Corporativo)')
                ->delete();
        }
    }
}
