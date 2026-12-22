<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVacacionesCortesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('vacaciones_cortes')) {
            Schema::create('vacaciones_cortes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('idEmpleado')->index();
                $table->date('fechaCorte');
                $table->integer('diasPendientes')->default(0);
                $table->text('observaciones')->nullable();
                $table->unsignedBigInteger('idUsuario')->nullable();
                $table->string('realizadoPor')->nullable();
                $table->boolean('activo')->default(1);
                $table->boolean('eliminado')->default(0);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('vacaciones_cortes');
    }
}
