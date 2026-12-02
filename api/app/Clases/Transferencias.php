<?php  
  namespace App\Clases;
  use App\Transferencia;
  use App\Ingreso;
  use App\Egreso;
  use App\Calendario;
  use App\Nivele;
  use App\Sucursale;
  use App\Clases\Folios;
  use Illuminate\Support\Facades\DB;
  use Carbon\Carbon;

  class Transferencias{
    public function __construct(){}
  	
    function recibidas($sucursalID){
      try {
        return Transferencia::join('calendarios', 'idCalendario', '=', 'calendarios.id')->
          join('niveles', 'idNivel', '=', 'niveles.id')->
          where('idSucursalEntrada', '=', $sucursalID)->
          where('transferencias.eliminado', '=', 0)->
          where('transferencias.aceptado', '=', 0)->
          select('transferencias.*', 'calendarios.nombre as calendario', 'niveles.nombre as nivel')->get();
      } catch (\Exception $e) {
        return null;
      }
    }

    function creadas($calendarioID = null){
      try {
        return DB::table('transferencias')
          ->leftJoin('calendarios', 'transferencias.idCalendario', '=', 'calendarios.id')
          ->leftJoin('niveles', 'transferencias.idNivel', '=', 'niveles.id')
          ->leftJoin('sucursales as se', 'transferencias.idSucursalEntrada', '=', 'se.id')
          ->leftJoin('sucursales as ss', 'transferencias.idSucursalSalida', '=', 'ss.id')
          ->leftJoin('usuarios as uc', 'transferencias.idUsuarioCreo', '=', 'uc.id')
          ->leftJoin('empleados as ec', 'uc.idEmpleado', '=', 'ec.id')
          ->leftJoin('usuarios as ua', 'transferencias.idUsuarioAcepto', '=', 'ua.id')
          ->leftJoin('empleados as ea', 'ua.idEmpleado', '=', 'ea.id')
          ->where('transferencias.eliminado', '=', 0)
          ->select(
            'transferencias.*',
            'calendarios.nombre as calendario',
            'niveles.nombre as nivel',
            'se.nombre as entrada',
            'se.nombre as sucursal',
            'ss.nombre as salida',
            DB::raw('COALESCE(ec.nombre, uc.usuario) as creo'),
            DB::raw('COALESCE(ea.nombre, ua.usuario) as acepto'),
            DB::raw("CONCAT('$', FORMAT(IFNULL(transferencias.monto, 0), 2)) as formato"),
            DB::raw("CONCAT('$', FORMAT(IFNULL(transferencias.monto, 0), 2)) as montoFormato"),
            DB::raw("IF(transferencias.created_at IS NOT NULL, DATE_FORMAT(transferencias.created_at, '%d/%m/%Y %H:%i:%s'), '') as date"),
            DB::raw("IF(transferencias.created_at IS NOT NULL, DATE_FORMAT(transferencias.created_at, '%d-%m-%Y %H:%i:%s'), '') as fechaFormato"),
            DB::raw("(CASE
              WHEN (transferencias.aceptado = 2 OR transferencias.activo = 0) THEN 'bg-rojo'
              WHEN (transferencias.aceptado = 1) THEN 'bg-verde'
              ELSE 'bg-amarillo'
            END) as bg")
          )
          ->orderBy('transferencias.id', 'desc')
          ->get();
      } catch (\Exception $e) {
        return [];
      }
    }

    function nueva($monto, $calendarioID, $nivelID, $sucursalID, $usuarioID, $sucursalSalidaID){
      try {
        return Transferencia::create([
            'idSucursalSalida' => $sucursalSalidaID,
            'idSucursalEntrada' => $sucursalID,
            'monto' => $monto,
            'aceptado' => 0,
            'idCalendario' => $calendarioID,
            'idUsuarioCreo' => $usuarioID,
            'idNivel' => $nivelID,
            'activo' => 1,
            'eliminado' => 0
        ]);
      } catch (\Exception $e) {
        return null;
      }
    }

    function completar($transferencia){
      try {
        if (!$transferencia) {
          return null;
        }
        $sucursalEntrada = DB::table('sucursales')->where('id', '=', $transferencia->idSucursalEntrada)->value('nombre');
        $sucursalSalida = DB::table('sucursales')->where('id', '=', $transferencia->idSucursalSalida)->value('nombre');
        $calendario = DB::table('calendarios')->where('id', '=', $transferencia->idCalendario)->value('nombre');

        $transferencia->sucursal = $sucursalEntrada;
        $transferencia->entrada = $sucursalEntrada;
        $transferencia->salida = $sucursalSalida;
        $transferencia->calendario = $calendario;
        $transferencia->formato = "$".number_format(floatval($transferencia->monto), 2, '.', ',');
        $transferencia->montoFormato = $transferencia->formato;
        $transferencia->date = $transferencia->created_at ? Carbon::parse($transferencia->created_at)->format('d/m/Y H:i:s') : '';
        $transferencia->fechaFormato = $transferencia->created_at ? Carbon::parse($transferencia->created_at)->format('d-m-Y H:i:s') : '';
        $aceptado = intval($transferencia->aceptado);
        $transferencia->bg = ($aceptado === 2 || intval($transferencia->activo) === 0)
          ? 'bg-rojo'
          : (($aceptado === 1) ? 'bg-verde' : 'bg-amarillo');
        return $transferencia;
      } catch (\Exception $e) {
        return $transferencia;
      }
    }

    function listas(){
      try {
        return array(
          'calendarios' => Calendario::where('eliminado', '=', 0)->where('activo', '=', 1)->get(),
          'sucursales' => DB::table('sucursales')->where('eliminado', '=', 0)->select('id', 'nombre', 'abreviatura', 'activo', 'eliminado')->get(),
          'niveles' => Nivele::where('eliminado', '=', 0)->where('activo', '=', 1)->get()
        );
      } catch (\Exception $e) {
        return array(
          'calendarios' => [],
          'sucursales' => [],
          'niveles' => []
        );
      }
    }

    function agregarIngreso($monto, $sucursalID, $usuarioID, $id){
      try {
        $folios = new Folios();
        $transferencia = Transferencia::find($id);
        $folio = $folios->proximoIngreso($transferencia->idNivel, $transferencia->idCalendario, $sucursalID);

        return Ingreso::create([
            'concepto' => 'Transferencia de Corporativo',
            'monto' => $monto,
            'observaciones' => 'Transferencia de efectivo',
            'idRubro' => 2,
            'idTipo' => 4,
            'idSucursal' => $sucursalID,
            'idCalendario' => $transferencia->idCalendario,
            'idFormaPago' => 1,
            'idMetodoPago' => 1,
            'idUsuario' => $usuarioID,
            'idNivel' => $transferencia->idNivel,
            'folio' => $folio,
            'referencia' => 5,
            'activo' => 1,
            'eliminado' => 0,
        ]);
      } catch (\Exception $e) {
        return null;
      }
    }

    function agregarEgreso($monto, $sucursalID, $usuarioID, $id){
      try {
        $folios = new Folios();
        $transferencia = Transferencia::find($id);
        $folio = $folios->proximoEgreso($transferencia->idNivel, $transferencia->idCalendario, $sucursalID);

        return Egreso::create([
            'concepto' => 'Transferencia a Sucursal',
            'monto' => $monto,
            'observaciones' => 'Transferencia',
            'idRubro' => 2,
            'idTipo' => 3,
            'idSucursal' => $sucursalID,
            'idCalendario' => $transferencia->idCalendario,
            'idFormaPago' => 1,
            'idUsuario' => $usuarioID,
            'idNivel' => $transferencia->idNivel,
            'folio' => $folio,
            'referencia' => 5,
            'activo' => 1,
            'eliminado' => 0,
        ]);
      } catch (\Exception $e) {
        return null;
      }
    }

    function aceptarTransferencia($ingresoID, $egresoID, $usuarioID, $id){
      try {
        $dato = Transferencia::find($id);
        $dato->idUsuarioAcepto = $usuarioID;
        $dato->idIngreso = $ingresoID;
        $dato->aceptado = 1;
        $dato->idEgreso = $egresoID;
        $dato->save();

        return $dato;
      } catch (\Exception $e) {
        return null;
      }
    }

    function rechazarTransferencia($id){
      try {
        $dato = Transferencia::find($id);
        $dato->aceptado = 2;
        $dato->save();

        return $dato;
      } catch (\Exception $e) {
        return null;
      }
    }
  }

?>