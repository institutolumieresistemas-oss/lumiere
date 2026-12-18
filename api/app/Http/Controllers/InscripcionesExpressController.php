<?php

namespace App\Http\Controllers;

use App\Banco;
use App\Calendario;
use App\Cuenta;
use App\Ficha;
use App\Formaspago;
use App\Ingreso;
use App\Metodospago;
use App\Nivele;
use App\Sucursale;
use App\Models\InscripcionExpress;
use App\Models\InscripcionExpressPago;
use App\Clases\Consultas;
use App\Clases\Folios;
use App\Clases\Ingresos;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Throwable;

class InscripcionesExpressController extends Controller
{
    public function mostrar(Request $request)
    {
        try {
            $sucursalID = intval($request->input('sucursalID', 0));
            $usuarioID = intval($request->input('usuarioID', 0));
            $estatus = trim((string) $request->input('estatus', ''));

            $query = InscripcionExpress::with(['pagos.ingreso'])
                ->where('eliminado', 0)
                ->orderByRaw("CASE WHEN estatus = 'pendiente' THEN 0 ELSE 1 END")
                ->orderBy('id', 'desc');

            // Si no es Dirección/Corporativo (id 1 o 10), mostrar las de su sucursal o las creadas por el usuario
            if ($sucursalID > 0 && !in_array($sucursalID, [1, 10], true)) {
                $query->where(function ($q) use ($sucursalID, $usuarioID) {
                    $q->where('idSucursal', $sucursalID);
                    if ($usuarioID > 0) {
                        $q->orWhere('idUsuario', $usuarioID);
                    }
                });
            }

            if ($estatus !== '' && in_array($estatus, ['pendiente', 'completada', 'cancelada'], true)) {
                $query->where('estatus', $estatus);
            }

            $registros = $query->get();

            $calendariosMap = Calendario::where('eliminado', 0)->pluck('nombre', 'id')->all();
            $nivelesMap = Nivele::where('eliminado', 0)->pluck('nombre', 'id')->all();
            $sucursalesMap = Sucursale::where('eliminado', 0)->pluck('nombre', 'id')->all();
            $formasMap = Formaspago::where('eliminado', 0)->pluck('nombre', 'id')->all();
            $metodosMap = Metodospago::where('eliminado', 0)->pluck('nombre', 'id')->all();
            $cuentasMap = Cuenta::where('eliminado', 0)->pluck('nombre', 'id')->all();
            $bancosMap = Banco::where('eliminado', 0)->pluck('nombre', 'id')->all();

            $fichasIds = $registros->pluck('idFicha')->filter()->unique()->values()->all();
            $fichasMap = !empty($fichasIds)
                ? Ficha::whereIn('id', $fichasIds)->pluck('folio', 'id')->all()
                : [];

            $datos = $registros->map(function ($item) use (
                $calendariosMap,
                $nivelesMap,
                $sucursalesMap,
                $formasMap,
                $metodosMap,
                $cuentasMap,
                $bancosMap,
                $fichasMap
            ) {
                $pagosFormateados = $item->pagos->map(function ($pago) use (
                    $formasMap,
                    $metodosMap,
                    $cuentasMap,
                    $bancosMap
                ) {
                    return [
                        'id' => intval($pago->id),
                        'idIngreso' => intval($pago->idIngreso),
                        'folio' => $pago->ingreso ? ($pago->ingreso->folio ?? '') : '',
                        'monto' => round(floatval($pago->monto), 2),
                        'idFormaPago' => intval($pago->idFormaPago),
                        'formaPago' => $formasMap[$pago->idFormaPago] ?? '',
                        'idMetodoPago' => intval($pago->idMetodoPago),
                        'metodoPago' => $metodosMap[$pago->idMetodoPago] ?? '',
                        'idBanco' => intval($pago->idBanco),
                        'banco' => $bancosMap[$pago->idBanco] ?? '',
                        'idCuenta' => intval($pago->idCuenta),
                        'cuenta' => $cuentasMap[$pago->idCuenta] ?? '',
                        'referencia' => $pago->referencia ?? '',
                        'nombreCuenta' => $pago->nombreCuenta ?? '',
                        'fecha' => $pago->fecha ?? '',
                        'tieneImagen' => !empty($pago->imagen),
                        'observaciones' => $pago->observaciones ?? '',
                        'created_at' => $pago->created_at ? $pago->created_at->format('Y-m-d H:i') : '',
                    ];
                })->values()->all();

                $totalPagado = round(array_reduce($pagosFormateados, function ($acc, $p) {
                    return $acc + floatval($p['monto']);
                }, 0.0), 2);

                return [
                    'id' => intval($item->id),
                    'nombre' => $item->nombre,
                    'celular' => $item->celular,
                    'tipoContacto' => $item->tipoContacto,
                    'idCalendario' => intval($item->idCalendario),
                    'calendario' => $calendariosMap[$item->idCalendario] ?? '',
                    'idNivel' => intval($item->idNivel),
                    'nivel' => $nivelesMap[$item->idNivel] ?? '',
                    'idSucursal' => intval($item->idSucursal),
                    'sucursal' => $sucursalesMap[$item->idSucursal] ?? '',
                    'observaciones' => $item->observaciones ?? '',
                    'estatus' => $item->estatus,
                    'idFicha' => $item->idFicha ? intval($item->idFicha) : null,
                    'folioFicha' => ($item->idFicha && isset($fichasMap[$item->idFicha])) ? $fichasMap[$item->idFicha] : '',
                    'totalPagado' => $totalPagado,
                    'cantidadPagos' => count($pagosFormateados),
                    'pagos' => $pagosFormateados,
                    'created_at' => $item->created_at ? $item->created_at->toIso8601String() : '',
                    'completadaEn' => $item->completadaEn ?? null,
                ];
            })->values()->all();

            $catalogos = [
                'calendarios' => Calendario::where('eliminado', 0)->where('activo', 1)->orderBy('id', 'desc')->get(),
                'niveles' => Nivele::where('eliminado', 0)->where('activo', 1)->get(),
                'sucursales' => Sucursale::where('eliminado', 0)
                    ->where('activo', 1)
                    ->whereNotIn('id', [1, 10])
                    ->orderBy('nombre', 'asc')
                    ->get(),
                'formas' => Formaspago::where('eliminado', 0)->where('activo', 1)->get(),
                'metodos' => Metodospago::where('eliminado', 0)->where('activo', 1)->get(),
                'bancos' => Banco::where('eliminado', 0)->where('activo', 1)->get(),
                'cuentas' => Cuenta::where('eliminado', 0)->where('activo', 1)->get(),
            ];

            return response()->json([
                'registros' => $datos,
                'catalogos' => $catalogos,
            ], 200);
        } catch (Throwable $e) {
            return response()->json('Error al consultar inscripciones express', 400);
        }
    }

    public function nuevo(Request $request)
    {
        $transaccionIniciada = false;
        try {
            $nombre = trim((string) $request->input('nombre', ''));
            $celular = trim((string) $request->input('celular', ''));
            $tipoContacto = trim((string) $request->input('tipoContacto', 'alumno'));
            if (!in_array($tipoContacto, ['alumno', 'tutor'], true)) {
                $tipoContacto = 'alumno';
            }

            if ($nombre === '') {
                return response()->json('Debes ingresar el nombre del alumno o padre/tutor', 400);
            }
            if ($celular === '') {
                return response()->json('Debes ingresar el número de celular', 400);
            }

            $idCalendario = intval($request->input('idCalendario') ?: $request->input('calendarioID', 0));
            $idNivel = intval($request->input('idNivel', 0));
            $idSucursal = intval($request->input('idSucursal', 0));
            if ($idSucursal <= 0) {
                $sucursalSesion = intval($request->input('sucursalID', 0));
                if ($sucursalSesion > 0 && !in_array($sucursalSesion, [1, 10], true)) {
                    $idSucursal = $sucursalSesion;
                }
            }
            $usuarioID = intval($request->input('usuarioID', 0));
            if ($usuarioID <= 0) {
                $usuarioID = intval(auth()->id() ?? 0);
            }

            if ($idCalendario <= 0 || !Calendario::where('id', $idCalendario)->where('eliminado', 0)->exists()) {
                return response()->json('Debes seleccionar un calendario válido', 400);
            }
            if ($idNivel <= 0 || !Nivele::where('id', $idNivel)->where('eliminado', 0)->exists()) {
                return response()->json('Debes seleccionar un nivel válido', 400);
            }
            if (
                $idSucursal <= 0 ||
                in_array($idSucursal, [1, 10], true) ||
                !Sucursale::where('id', $idSucursal)->where('eliminado', 0)->where('activo', 1)->exists()
            ) {
                return response()->json('Debes seleccionar una sucursal válida (no Corporativo/Dirección)', 400);
            }

            $pagosReq = $request->input('pagos', []);
            if (!is_array($pagosReq) || count($pagosReq) === 0) {
                return response()->json('Debes registrar al menos un pago para la inscripción express', 400);
            }

            $pagosValidados = [];
            foreach ($pagosReq as $pagoItem) {
                $validado = $this->validarPago($pagoItem);
                if (is_string($validado)) {
                    return response()->json($validado, 400);
                }
                $pagosValidados[] = $validado;
            }

            Consultas::start();
            $transaccionIniciada = true;

            $express = InscripcionExpress::create([
                'nombre' => $nombre,
                'celular' => $celular,
                'tipoContacto' => $tipoContacto,
                'idCalendario' => $idCalendario,
                'idNivel' => $idNivel,
                'idSucursal' => $idSucursal,
                'idUsuario' => $usuarioID,
                'observaciones' => trim((string) $request->input('observaciones', '')),
                'estatus' => 'pendiente',
                'activo' => 1,
                'eliminado' => 0,
            ]);

            $pagosCreados = [];
            foreach ($pagosValidados as $pagoData) {
                $creado = $this->registrarPagoConIngreso($express, $pagoData, $idSucursal, $usuarioID);
                if (!$creado) {
                    Consultas::rollback();
                    $transaccionIniciada = false;
                    return response()->json('Error al registrar el ingreso del pago', 400);
                }
                $pagosCreados[] = $creado;
            }

            Consultas::commit();
            $transaccionIniciada = false;

            return response()->json([
                'inscripcionExpress' => $express,
                'pagos' => $pagosCreados,
            ], 200);
        } catch (Throwable $e) {
            if ($transaccionIniciada) {
                Consultas::rollback();
            }
            return response()->json('Error en el servidor al guardar la inscripción express', 400);
        }
    }

    public function agregarPago(Request $request)
    {
        $transaccionIniciada = false;
        try {
            $idExpress = intval($request->input('idInscripcionExpress', 0));
            if ($idExpress <= 0) {
                return response()->json('Inscripción express inválida', 400);
            }

            $pagoReq = $request->input('pago', $request->all());
            $pagoValidado = $this->validarPago($pagoReq);
            if (is_string($pagoValidado)) {
                return response()->json($pagoValidado, 400);
            }

            $usuarioID = intval($request->input('usuarioID', 0));
            if ($usuarioID <= 0) {
                $usuarioID = intval(auth()->id() ?? 0);
            }

            Consultas::start();
            $transaccionIniciada = true;

            $express = InscripcionExpress::where('id', $idExpress)
                ->where('eliminado', 0)
                ->lockForUpdate()
                ->first();

            if (!$express) {
                Consultas::rollback();
                $transaccionIniciada = false;
                return response()->json('No se encontró la inscripción express', 400);
            }

            if ($express->estatus !== 'pendiente') {
                Consultas::rollback();
                $transaccionIniciada = false;
                return response()->json('Esta inscripción express ya fue completada o cancelada', 400);
            }

            $idSucursal = intval($express->idSucursal ?: 0);
            $idSucursalReq = intval($request->input('idSucursal', 0));
            if ($idSucursalReq > 0 && !in_array($idSucursalReq, [1, 10], true)) {
                $idSucursal = $idSucursalReq;
                if (in_array(intval($express->idSucursal), [0, 1, 10], true)) {
                    $express->idSucursal = $idSucursal;
                    $express->save();
                }
            }
            if (
                $idSucursal <= 0 ||
                in_array($idSucursal, [1, 10], true) ||
                !Sucursale::where('id', $idSucursal)->where('eliminado', 0)->where('activo', 1)->exists()
            ) {
                Consultas::rollback();
                $transaccionIniciada = false;
                return response()->json('Debes seleccionar una sucursal válida para registrar el pago', 400);
            }

            $creado = $this->registrarPagoConIngreso($express, $pagoValidado, $idSucursal, $usuarioID);
            if (!$creado) {
                Consultas::rollback();
                $transaccionIniciada = false;
                return response()->json('Error al registrar el ingreso del pago', 400);
            }

            Consultas::commit();
            $transaccionIniciada = false;

            return response()->json($creado, 200);
        } catch (Throwable $e) {
            if ($transaccionIniciada) {
                Consultas::rollback();
            }
            return response()->json('Error en el servidor al registrar el pago', 400);
        }
    }

    public function eliminar(Request $request)
    {
        try {
            $idExpress = intval($request->input('id', 0));
            $express = InscripcionExpress::with('pagos')
                ->where('id', $idExpress)
                ->where('eliminado', 0)
                ->first();

            if (!$express) {
                return response()->json('No se encontró el registro', 400);
            }

            if ($express->estatus === 'completada') {
                return response()->json('No puedes eliminar una inscripción express ya completada', 400);
            }

            if ($express->pagos->count() > 0) {
                return response()->json('No se puede eliminar porque ya tiene ingresos registrados. Cancélala o completa la inscripción.', 400);
            }

            $express->eliminado = 1;
            $express->save();

            return response()->json($express, 200);
        } catch (Throwable $e) {
            return response()->json('Error en el servidor', 400);
        }
    }

    private function validarPago($dato)
    {
        if (!is_array($dato)) {
            return 'Datos de pago inválidos';
        }

        $rawMonto = str_replace(',', '', trim((string) ($dato['monto'] ?? '')));
        if ($rawMonto === '' || !is_numeric($rawMonto) || floatval($rawMonto) <= 0) {
            return 'El monto del pago debe ser mayor a 0';
        }
        $monto = round(floatval($rawMonto), 2);

        $idFormaPago = intval($dato['idFormaPago'] ?? 0);
        if ($idFormaPago <= 0 || !Formaspago::where('id', $idFormaPago)->where('eliminado', 0)->exists()) {
            return 'Debes seleccionar una forma de pago válida';
        }

        $idMetodoPago = intval($dato['idMetodoPago'] ?? 0);
        if ($idMetodoPago <= 0) {
            $idMetodoPago = 2; // Parcialidad / Abono por defecto
        }

        $idBanco = 0;
        $idCuenta = 0;
        $referencia = '';
        $nombreCuenta = '';
        $imagen = '';
        $fecha = Carbon::now()->toDateString();

        if ($idFormaPago > 1) {
            $idBanco = intval($dato['idBanco'] ?? 0);
            $idCuenta = intval($dato['idCuenta'] ?? 0);
            $referencia = trim((string) ($dato['referencia'] ?? ''));
            $nombreCuenta = trim((string) ($dato['nombreCuenta'] ?? $dato['nombre'] ?? ''));
            $imagen = (string) ($dato['imagen'] ?? '');
            $fechaInput = trim((string) ($dato['fecha'] ?? ''));

            if ($idBanco <= 0) {
                return 'Debes seleccionar un banco para pagos que no son en efectivo';
            }
            if ($idCuenta <= 0 || !Cuenta::where('id', $idCuenta)->where('eliminado', 0)->exists()) {
                return 'Debes seleccionar una cuenta bancaria válida';
            }
            if ($referencia === '') {
                return 'Debes ingresar la clave de rastreo o referencia del pago';
            }
            if ($nombreCuenta === '') {
                return 'Debes ingresar el nombre del titular o concepto bancario';
            }
            if ($fechaInput !== '') {
                $fecha = $fechaInput;
            }
        }

        return [
            'monto' => $monto,
            'idFormaPago' => $idFormaPago,
            'idMetodoPago' => $idMetodoPago,
            'idBanco' => $idBanco,
            'idCuenta' => $idCuenta,
            'referencia' => $referencia,
            'nombreCuenta' => $nombreCuenta,
            'imagen' => $imagen,
            'fecha' => $fecha,
            'observaciones' => trim((string) ($dato['observaciones'] ?? '')),
        ];
    }

    private function registrarPagoConIngreso(InscripcionExpress $express, array $pagoData, int $sucursalID, int $usuarioID)
    {
        $folios = new Folios();
        $ingresos = new Ingresos();

        $folio = $folios->proximoIngreso($express->idNivel, $express->idCalendario, $sucursalID);
        $etiquetaContacto = ($express->tipoContacto === 'tutor') ? 'Tutor' : 'Alumno';
        $obsIngreso = 'Inscripcion Express #' . $express->id . ' (' . $etiquetaContacto . ': ' . $express->nombre . ' - ' . $express->celular . ')';
        if ($pagoData['observaciones'] !== '') {
            $obsIngreso .= ' | ' . $pagoData['observaciones'];
        }

        $ingreso = $ingresos->nuevo(
            'Abono',
            $pagoData['monto'],
            $obsIngreso,
            1, // idRubro = 1 (Alumnos / Inscripciones)
            2, // idTipo = 2 (Abono)
            $sucursalID,
            $express->idCalendario,
            $pagoData['idFormaPago'],
            $pagoData['idMetodoPago'],
            $usuarioID,
            2, // referencia = 2 (mismo tipo que pagos de inscripción)
            $express->idNivel,
            $folio,
            $pagoData['imagen'],
            $pagoData['idBanco'],
            $pagoData['referencia'],
            $pagoData['nombreCuenta'],
            $pagoData['idCuenta'],
            $pagoData['fecha']
        );

        if (!$ingreso) {
            return null;
        }

        $pago = InscripcionExpressPago::create([
            'idInscripcionExpress' => $express->id,
            'idIngreso' => $ingreso->id,
            'idUsuario' => $usuarioID,
            'monto' => $pagoData['monto'],
            'idFormaPago' => $pagoData['idFormaPago'],
            'idMetodoPago' => $pagoData['idMetodoPago'],
            'idBanco' => $pagoData['idBanco'],
            'idCuenta' => $pagoData['idCuenta'],
            'referencia' => $pagoData['referencia'],
            'nombreCuenta' => $pagoData['nombreCuenta'],
            'fecha' => $pagoData['fecha'],
            'imagen' => $pagoData['imagen'],
            'observaciones' => $pagoData['observaciones'],
            'activo' => 1,
            'eliminado' => 0,
        ]);

        return [
            'pago' => $pago,
            'ingreso' => $ingreso,
            'folio' => $ingreso->folio ?? $folio,
        ];
    }
}
