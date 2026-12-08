<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInscripcionesExpressTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('inscripciones_express')) {
            Schema::create('inscripciones_express', function (Blueprint $table) {
                $table->increments('id');
                $table->string('nombre', 255);
                $table->string('celular', 30);
                $table->string('tipoContacto', 20)->default('alumno'); // alumno | tutor
                $table->unsignedInteger('idCalendario');
                $table->unsignedInteger('idNivel');
                $table->unsignedInteger('idSucursal');
                $table->unsignedInteger('idUsuario');
                $table->text('observaciones')->nullable();
                $table->string('estatus', 20)->default('pendiente'); // pendiente | completada | cancelada
                $table->unsignedInteger('idFicha')->nullable();
                $table->unsignedInteger('completadaPor')->nullable();
                $table->timestamp('completadaEn')->nullable();
                $table->tinyInteger('activo')->default(1);
                $table->tinyInteger('eliminado')->default(0);
                $table->timestamps();

                $table->index(['eliminado', 'estatus'], 'idx_inscripciones_express_estatus');
                $table->index(['idSucursal', 'idCalendario'], 'idx_inscripciones_express_suc_cal');
            });
        }

        if (!Schema::hasTable('inscripcion_express_pagos')) {
            Schema::create('inscripcion_express_pagos', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('idInscripcionExpress');
                $table->unsignedInteger('idIngreso');
                $table->unsignedInteger('idUsuario');
                $table->decimal('monto', 12, 2);
                $table->unsignedInteger('idFormaPago');
                $table->unsignedInteger('idMetodoPago')->default(2);
                $table->unsignedInteger('idBanco')->default(0);
                $table->unsignedInteger('idCuenta')->default(0);
                $table->string('referencia', 255)->nullable();
                $table->string('nombreCuenta', 255)->nullable();
                $table->date('fecha')->nullable();
                $table->longText('imagen')->nullable();
                $table->string('observaciones', 255)->nullable();
                $table->tinyInteger('activo')->default(1);
                $table->tinyInteger('eliminado')->default(0);
                $table->timestamps();

                $table->index('idInscripcionExpress', 'idx_express_pagos_express');
                $table->index('idIngreso', 'idx_express_pagos_ingreso');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('inscripcion_express_pagos');
        Schema::dropIfExists('inscripciones_express');
    }
}
