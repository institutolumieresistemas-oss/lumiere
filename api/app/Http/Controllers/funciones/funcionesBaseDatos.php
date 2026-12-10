<?php  
	use Illuminate\Support\Facades\DB;
	use App\Ficha;
	use App\Egreso;

	function datosFichaAlumno($idAlumno, $idFicha){
		try {
			$consulta = "SELECT CONCAT(a.nombre, ' ', a.apellidoPaterno, ' ', a.apellidoMaterno) AS alumno,
						c.nombre AS curso, cl.nombre AS calendario, 
						COALESCE(de.promedio, 0) AS promedio, 
						COALESCE(ca.puntaje, 0) AS puntaje
						FROM fichas f
						JOIN alumnos a ON a.id = f.idAlumno
						JOIN grupos g ON g.id = f.idGrupo
						JOIN altacursos ac ON ac.id = g.idAltaCurso
						JOIN cursos c ON c.id = ac.idCurso
						JOIN calendarios cl ON cl.id = ac.idCalendario
						LEFT JOIN datosescolares de ON de.idAlumno = a.id
						LEFT JOIN aspiraciones ap ON ap.idFicha = f.id
						LEFT JOIN carreras ca ON ca.id = ap.idCarrera
						WHERE f.id = ?";
			$registro = DB::select($consulta, [$idFicha]);
			if (count($registro) > 0) {
				return $registro[0];
			}
			$default = new \stdClass();
			$default->alumno = 'Alumno';
			$default->curso = 'Curso';
			$default->calendario = '';
			$default->promedio = 0;
			$default->puntaje = 0;
			return $default;
		} catch (\Throwable $e) {
			$default = new \stdClass();
			$default->alumno = 'Alumno';
			$default->curso = 'Curso';
			$default->calendario = '';
			$default->promedio = 0;
			$default->puntaje = 0;
			return $default;
		}
	}

	function alumnoFicha($idFicha, $idExamen){
		try {
			$consulta = "SELECT c.puntaje, d.promedio, e.forma, f.idNivel, f.id as idFicha, e.id as idExamen
						FROM alumnos a, fichas f, datosescolares d, aspiraciones ap, carreras c, examenes e
						WHERE a.id = f.idAlumno AND d.idAlumno = a.id AND ap.idFicha = f.id AND c.id = ap.idCarrera
						AND f.id = $idFicha AND e.id = $idExamen";
			$respuesta = DB::select($consulta, array());
			return $respuesta;
		} catch (Exception $e) {
			return null;
		}
	}

	function traerExamenesFicha($idFicha){
		try {
			$consulta = "SELECT e.*
						FROM examenes e, examenpermisos ep, grupos g, altacursos ac, fichas f
						WHERE ep.idExamen = e.id AND f.idGrupo = g.id AND g.idAltaCurso = ac.id 
						AND ac.idNivel = ep.idNivel AND ep.idSubnivel = ac.idSubnivel 
						AND ep.idCategoria = ac.idCategoria AND f.id = $idFicha AND ac.inicio <= e.inicio
						AND (SELECT COUNT(*) FROM calificaciones WHERE idExamen = e.id AND idFicha = $idFicha) > 0
						ORDER BY e.inicio ASC";
			$registro = DB::select($consulta, array());
			return $registro;
		} catch (Exception $e) {
			return null;
		}
	}

	function traerExamenesGrupo($idGrupo){
		try {
			$consulta = "SELECT e.*
						FROM examenes e, grupos g, altacursos ac
						WHERE g.idAltaCurso = ac.id AND g.id = $idGrupo
						AND (
							e.idCalendario = ac.idCalendario 
							OR (e.inicio >= ac.inicio AND e.fin <= ac.fin)
						)
						AND e.eliminado = 0
						ORDER BY e.inicio ASC";
			$registro = DB::select($consulta, array());
			return $registro;
		} catch (Exception $e) {
			return null;
		}
	}

	function examenCompletado($idExamen, $idFicha){
		try {
			$consulta = "SELECT ep.porcentaje
						FROM examenporcentajes ep
						WHERE ep.idExamen = $idExamen AND 
						(
							SELECT COUNT(*) 
							FROM calificaciones c, seccionesporcentajes sp 
							WHERE c.idSeccion = sp.idSeccion AND c.idExamen = $idExamen AND c.idFicha = $idFicha
						) = (
							SELECT COUNT(*) 
							FROM seccionesporcentajes sp, examenporcentajes ep 
							WHERE ep.idExamen = $idExamen AND sp.idPorcentaje = ep.id
						)";
			$registros = DB::select($consulta, array());
			if (count($registros) > 0) {
				return true;
			}
			$directas = DB::select("SELECT COUNT(*) AS total FROM secciones WHERE idExamen = ? AND eliminado = 0", [$idExamen]);
			$total = intval($directas[0]->total ?? 0);
			if ($total > 0) {
				$calificadas = DB::select("SELECT COUNT(*) AS total FROM calificaciones WHERE idExamen = ? AND idFicha = ?", [$idExamen, $idFicha]);
				return intval($calificadas[0]->total ?? 0) >= $total;
			}
			$hasCal = DB::select("SELECT id FROM calificaciones WHERE idExamen = ? AND idFicha = ? LIMIT 1", [$idExamen, $idFicha]);
			return count($hasCal) > 0;
		} catch (\Throwable $e) {
			return false;
		}
	}

	function alumno($idFicha){
		try {
			$consulta = "SELECT c.puntaje, d.promedio, f.idNivel, f.id as idFicha
						FROM alumnos a, fichas f, datosescolares d, aspiraciones ap, carreras c
						WHERE a.id = f.idAlumno AND d.idAlumno = a.id AND ap.idFicha = f.id AND c.id = ap.idCarrera
						AND f.id = $idFicha";
			$respuesta = DB::select($consulta, array());
			return $respuesta;
		} catch (Exception $e) {
			return null;
		}
	}

	function traerSecciones($idPorcentaje, $idFicha, $idExamen){
		try {
			$consulta = "SELECT s.nombre, s.id AS idSeccion, 
							IF((SELECT COUNT(*) FROM calificaciones WHERE idSeccion = s.id AND idFicha = $idFicha) > 0 , 
								(SELECT aciertos FROM calificaciones WHERE idSeccion = s.id AND idFicha = $idFicha LIMIT 1), 
								0) AS aciertos,
							IF((SELECT COUNT(*) FROM calificaciones WHERE idSeccion = s.id AND idFicha = $idFicha) > 0 , 
								(SELECT errores FROM calificaciones WHERE idSeccion = s.id AND idFicha = $idFicha LIMIT 1), 
								0) AS errores,
							IF((SELECT COUNT(*) FROM calificaciones WHERE idSeccion = s.id AND idFicha = $idFicha) > 0 , 
								(SELECT ausentes FROM calificaciones WHERE idSeccion = s.id AND idFicha = $idFicha LIMIT 1), 
								0) AS ausentes,
							IF((SELECT COUNT(*) FROM calificaciones WHERE idSeccion = s.id AND idFicha = $idFicha) > 0 , true, false) AS calificada
							FROM examenporcentajes ep, seccionesporcentajes sp, secciones s
							WHERE ep.idExamen = $idExamen AND sp.idPorcentaje = $idPorcentaje AND sp.idSeccion = s.id 
							AND sp.idPorcentaje = ep.id AND s.eliminado = 0";
			$respuesta = DB::select($consulta, array());
			return $respuesta;
		} catch (Exception $e) {
			return array();
		}
	}

	function traerSeccionesAusentes($idExamen){
		try {
			$consulta = "SELECT s.nombre, s.id AS idSeccion, 
						IF((SELECT COUNT(*) FROM calificaciones WHERE idSeccion = s.id AND idFicha = 157) > 0 , 
							(SELECT aciertos FROM calificaciones WHERE idSeccion = s.id AND idFicha = 157 LIMIT 1), 
							0) AS aciertos,
						IF((SELECT COUNT(*) FROM calificaciones WHERE idSeccion = s.id AND idFicha = 157) > 0 , 
							(SELECT errores FROM calificaciones WHERE idSeccion = s.id AND idFicha = 157 LIMIT 1), 
							0) AS errores,
						IF((SELECT COUNT(*) FROM calificaciones WHERE idSeccion = s.id AND idFicha = 157) > 0 , 
							(SELECT ausentes FROM calificaciones WHERE idSeccion = s.id AND idFicha = 157 LIMIT 1), 
							0) AS ausentes,
						IF((SELECT COUNT(*) FROM calificaciones WHERE idSeccion = s.id) > 0 , true, false) AS calificada
						FROM secciones s
						WHERE s.idExamen = 1 AND s.valido = 0 and s.eliminado = 0";
			$respuesta = DB::select($consulta, array());
			return $respuesta;
		} catch (Exception $e) {
			return array();
		}
	}

	function traerTotalPreguntas($idPorcentaje){
		try {
			$consulta = "SELECT COUNT(*) AS totalPreguntas, e.nombre FROM preguntas p, examenporcentajes e, seccionesporcentajes s WHERE s.idPorcentaje = e.id AND p.idSeccion = s.idSeccion AND e.id = $idPorcentaje GROUP BY e.nombre";
			$respuesta = DB::select($consulta, array());
			return $respuesta;
		} catch (Exception $e) {
			return $e;
		}
	}

	function traerTotalAciertos($secciones){
		try {
			$aciertos = 0;
			foreach ($secciones as $seccion) {
				$aciertos = $aciertos + intval($seccion->aciertos);
			}
			return $aciertos;
		} catch (Exception $e) {
			return null;
		}
	}

	function traerCalificacionExamen($idExamen, $idFicha){
		try {
			$consulta = "SELECT e.forma, ep.porcentaje, ep.id, ep.nombre 
							FROM examenporcentajes ep, examenes e
							WHERE ep.idExamen = $idExamen AND ep.idExamen = e.id";
			$porcentajes = DB::select($consulta, array());
			$promedioExamen = 0;
			if (count($porcentajes) > 0) {
				foreach ($porcentajes as $porcentaje) {
					$idPorcentaje = $porcentaje->id;
					$totalPreguntas = 0;
					$totalAciertos = 0;
					$consulta = "SELECT s.nombre, c.aciertos, 
								(SELECT COUNT(*) FROM preguntas WHERE idSeccion = s.id) AS total
								FROM calificaciones c, secciones s, examenporcentajes ep, seccionesporcentajes sp
								WHERE c.idSeccion = s.id AND c.idFicha = $idFicha AND sp.idSeccion = s.id 
								AND ep.idExamen = $idExamen AND ep.id = sp.idPorcentaje AND ep.id = $idPorcentaje";
					$calificaciones = DB::select($consulta, array());
					foreach ($calificaciones as $calificacion) {
						$totalPreguntas = $totalPreguntas + $calificacion->total;
						$totalAciertos = $totalAciertos + $calificacion->aciertos;
					}
					if(count($calificaciones) > 0){
						if(intval($porcentaje->forma) === 1){
							$nombreArea = strtolower($porcentaje->nombre);
							$promedioSec = 200;
							if (strpos($nombreArea, 'lect') !== false || strpos($nombreArea, 'verb') !== false || strpos($nombreArea, 'espa') !== false || strpos($nombreArea, 'redac') !== false) {
								$promedioSec = obtenerPuntajePAALectura($totalAciertos) ?? 200;
							} else if (strpos($nombreArea, 'mate') !== false) {
								$promedioSec = obtenerPuntajePAAMatematicas($totalAciertos) ?? 200;
							} else {
								$promedioSec = intval((($totalAciertos / ($totalPreguntas > 0 ? $totalPreguntas : 1)) * 600) + 200);
							}
							$promedioExamen = $promedioExamen + floatval((($promedioSec - 200) / 600) * intval($porcentaje->porcentaje));
						}
					}else{
						$promedioExamen = 0;
					}
				}
			} else {
				// Fallback: direct sections from secciones table
				$examen = DB::select("SELECT forma FROM examenes WHERE id = ?", [$idExamen]);
				$forma = $examen ? intval($examen[0]->forma) : 0;
				$secciones = DB::select("
					SELECT s.id, s.nombre, s.totalPreguntas, c.aciertos,
					(SELECT COUNT(*) FROM preguntas WHERE idSeccion = s.id AND eliminado = 0) AS countPreg
					FROM secciones s
					JOIN calificaciones c ON c.idSeccion = s.id AND c.idFicha = ? AND c.idExamen = ?
					WHERE s.idExamen = ? AND s.eliminado = 0
				", [$idFicha, $idExamen, $idExamen]);
				if (count($secciones) > 0) {
					$totalAciertos = 0;
					$totalPreguntas = 0;
					foreach ($secciones as $sec) {
						$countPreg = intval($sec->totalPreguntas) > 0 ? intval($sec->totalPreguntas) : intval($sec->countPreg);
						$totalAciertos += intval($sec->aciertos);
						$totalPreguntas += $countPreg;
					}
					if ($totalPreguntas > 0) {
						if ($forma === 1) {
							$puntajePAA = obtenerPuntajePAALectura($totalAciertos) ?? 200;
							$promedioExamen = ($puntajePAA - 200) / 6;
						} else {
							$promedioExamen = ($totalAciertos / $totalPreguntas) * 100;
						}
					}
				}
			}
			return $promedioExamen;
		} catch (\Throwable $e) {
			return 0;
		}
	}

	function examenCalificado($idExamen, $idFicha){
		try {
			$consulta = "SELECT COUNT(*) AS calificadas, 
						(SELECT COUNT(*) FROM secciones s, seccionesporcentajes sp WHERE s.id = sp.idSeccion AND s.idExamen = $idExamen) AS total
						FROM secciones s, calificaciones c, seccionesporcentajes sp
						WHERE c.idSeccion = s.id AND sp.idSeccion = s.id
						AND c.idExamen = $idExamen AND c.idFicha = $idFicha";
			$registros = DB::select($consulta, array());
			if (count($registros) > 0 && intval($registros[0]->total) > 0) {
				return (intval($registros[0]->calificadas) === intval($registros[0]->total));
			}
			// Fallback: direct sections
			$directas = DB::select("SELECT COUNT(*) AS total FROM secciones WHERE idExamen = ? AND eliminado = 0", [$idExamen]);
			$totalDirectas = intval($directas[0]->total ?? 0);
			if ($totalDirectas > 0) {
				$calificadasDirectas = DB::select("SELECT COUNT(*) AS total FROM calificaciones WHERE idExamen = ? AND idFicha = ?", [$idExamen, $idFicha]);
				return (intval($calificadasDirectas[0]->total ?? 0) >= $totalDirectas);
			}
			$hasCal = DB::select("SELECT id FROM calificaciones WHERE idExamen = ? AND idFicha = ? LIMIT 1", [$idExamen, $idFicha]);
			return count($hasCal) > 0;
		} catch (\Throwable $e) {
			return false;
		}
	}

	function traerCalificacionSeccionesPorcentajes($idFicha, $idExamen){
		try {
			$consulta = "SELECT DISTINCT ep.nombre, ep.id as id, ep.porcentaje, e.forma,
						(SELECT SUM(aciertos) FROM calificaciones c, seccionesporcentajes ss WHERE c.idSeccion = ss.idSeccion AND c.idFicha = $idFicha AND c.idExamen = $idExamen AND ss.idPorcentaje = ep.id) as aciertosTotales,
						(SELECT COUNT(*) FROM preguntas p, seccionesporcentajes sq	WHERE p.idSeccion = sq.idSeccion AND sq.idPorcentaje = ep.id) as totalPreguntas
			FROM examenporcentajes ep, calificaciones c, seccionesporcentajes sp, examenes e, secciones s
			WHERE ep.idExamen = $idExamen AND sp.idPorcentaje = ep.id AND c.idExamen = $idExamen AND c.idFicha = $idFicha 
			AND c.idSeccion = sp.idSeccion AND ep.idExamen = e.id AND e.id = $idExamen and s.eliminado = 0 AND s.id = sp.idSeccion ";
			$registros = DB::select($consulta, array());
			foreach ($registros as $registro) {
				$aciertosTotales = intval($registro->aciertosTotales);
				$totalPreguntas = intval($registro->totalPreguntas);
				if (intval($registro->forma) === 1) {
					$nombreArea = strtolower($registro->nombre);
					$promedio = 200;
					if (strpos($nombreArea, 'lect') !== false || strpos($nombreArea, 'verb') !== false || strpos($nombreArea, 'espa') !== false || strpos($nombreArea, 'redac') !== false) {
						$promedio = obtenerPuntajePAALectura($aciertosTotales) ?? 200;
					} else if (strpos($nombreArea, 'mate') !== false) {
						$promedio = obtenerPuntajePAAMatematicas($aciertosTotales) ?? 200;
					} else {
						$promedio = intval((($aciertosTotales / ($totalPreguntas > 0 ? $totalPreguntas : 1)) * 600) + 200);
					}
					$registro->promedio = $promedio;
				} else {
					$registro->promedio = ($totalPreguntas > 0) ? (($aciertosTotales / $totalPreguntas) * $registro->porcentaje) : 0;
				}
				$registro->es = 1;
			}
			return $registros;
		} catch (\Throwable $e) {
			return array();
		}
	}

	function traerCalificacionSecciones($idFicha, $idExamen){
		try {
			$consulta = "SELECT s.nombre, s.id as id, 0 as es, e.forma,
						(SELECT aciertos FROM calificaciones WHERE idSeccion = s.id AND idFicha = $idFicha LIMIT 1) as aciertos,
						(SELECT COUNT(*) FROM preguntas WHERE idSeccion = s.id) as totalPreguntas
						FROM secciones s, examenes e
						WHERE s.idExamen = e.id AND e.id = $idExamen AND s.valido = 0 AND s.eliminado = 0";
			$registros = DB::select($consulta, array());
			foreach ($registros as $registro) {
				$aciertos = intval($registro->aciertos);
				$totalPreguntas = intval($registro->totalPreguntas);
				if (intval($registro->forma) === 1) {
					$nombreArea = strtolower($registro->nombre);
					$promedio = 200;
					if (strpos($nombreArea, 'lect') !== false || strpos($nombreArea, 'verb') !== false || strpos($nombreArea, 'espa') !== false || strpos($nombreArea, 'redac') !== false) {
						$promedio = obtenerPuntajePAALectura($aciertos) ?? 200;
					} else if (strpos($nombreArea, 'mate') !== false) {
						$promedio = obtenerPuntajePAAMatematicas($aciertos) ?? 200;
					} else {
						$promedio = intval((($aciertos / ($totalPreguntas > 0 ? $totalPreguntas : 1)) * 600) + 200);
					}
					$registro->promedio = $promedio;
				} else {
					$registro->promedio = ($totalPreguntas > 0) ? (($aciertos / $totalPreguntas) * 100) : 0;
				}
			}
			return $registros;
		} catch (\Throwable $e) {
			return array();
		}
	}

	function egresosGenerales($idCalendario, $idNivel){
		try {
			$registros=DB::table('egresos as e')
			->leftjoin('calendarios as c','e.idCalendario','=','c.id')
			->leftjoin('niveles as n','e.idNivel','=','n.id')
			->leftjoin('sucursales as s','e.idSucursal','=','s.id')
			->leftjoin('sucursales as sg','e.idSucursalGasto','=','sg.id')
			->leftjoin('rubrosegresos as re','e.idRubro','=','re.id')
			->leftjoin('tiposegresos as te','e.idTipo','=','te.id')
			->leftjoin('formaspagos as fp','e.idFormaPago','=','fp.id')
			->leftjoin('cuentas', 'e.idCuenta', '=', 'cuentas.id')
			->select(
				'e.id',
				'e.folio',
				'n.nombre as nivel',
				'c.nombre as calendario',
				's.nombre as sucursalCaptura',
				DB::raw("COALESCE(sg.nombre,'NA') as sucursalEgreso"),
				DB::raw('MONTHNAME(e.created_at) as mes'),
				DB::raw("DATE_FORMAT(e.created_at,'%Y-%m-%d') as fecha"),
				DB::raw("DATE_FORMAT(e.created_at,'%H:%i:%s') as hora"),
				're.nombre as rubro',
				'te.nombre as tipo',
				'e.concepto',
				'fp.nombre as forma',
				DB::raw("
			        CASE 
			            WHEN e.idFormaPago = 1 THEN 'Efectivo'
			            WHEN (e.idCuenta = 0 OR e.idCuenta IS NULL) THEN 'Efectivo'
			            ELSE COALESCE(cuentas.nombre, 'Cuenta General')
			        END as cuenta
			    "),
				'e.monto',
				'e.activo'
			)
			->where('e.idCalendario',$idCalendario)
			->where('e.idNivel',$idNivel)
			->get();
			return $registros;
		} catch (\Throwable $e) {
			return array();
		}
	}

	function egresosGeneralesCalendario($idCalendario){
		try {
			$registros=DB::table('egresos as e')
			->leftjoin('calendarios as c','e.idCalendario','=','c.id')
			->leftjoin('niveles as n','e.idNivel','=','n.id')
			->leftjoin('sucursales as s','e.idSucursal','=','s.id')
			->leftjoin('sucursales as sg','e.idSucursalGasto','=','sg.id')
			->leftjoin('rubrosegresos as re','e.idRubro','=','re.id')
			->leftjoin('tiposegresos as te','e.idTipo','=','te.id')
			->leftjoin('formaspagos as fp','e.idFormaPago','=','fp.id')
			->leftjoin('cuentas', 'e.idCuenta', '=', 'cuentas.id')
			->select(
				'e.id',
				'e.folio',
				'n.nombre as nivel',
				'c.nombre as calendario',
				's.nombre as sucursalCaptura',
				DB::raw("COALESCE(sg.nombre,'NA') as sucursalEgreso"),
				DB::raw('MONTHNAME(e.created_at) as mes'),
				DB::raw("DATE_FORMAT(e.created_at,'%Y-%m-%d') as fecha"),
				DB::raw("DATE_FORMAT(e.created_at,'%H:%i:%s') as hora"),
				're.nombre as rubro',
				'te.nombre as tipo',
				'e.concepto',
				'fp.nombre as forma',
				DB::raw("
			        CASE 
			            WHEN e.idFormaPago = 1 THEN 'Efectivo'
			            WHEN (e.idCuenta = 0 OR e.idCuenta IS NULL) THEN 'Efectivo'
			            ELSE COALESCE(cuentas.nombre, 'Cuenta General')
			        END as cuenta
			    "),
				'e.monto',
				'e.activo'
			)
			->where('e.idCalendario',$idCalendario)
			->get();
			return $registros;
		} catch (\Throwable $e) {
			return array();
		}
	}

	function departamentoEgreso($idEgreso){
		try {
			$consulta = "SELECT d.nombre AS departamento 
						FROM nominaegresos ne, nominas n, departamentos d
						WHERE ne.idNomina = n.id AND ne.idEgreso = ? AND d.id = n.idDepartamento";
			$registros = DB::select($consulta, [$idEgreso]);
			return $registros;
		} catch (\Throwable $e) {
			return array();
		}
	}

	function empleadoEgreso($idEgreso){
		try {
			$consulta = "SELECT e.nombre AS empleado 
						FROM nominaegresos ne, nominas n, empleados e
						WHERE ne.idNomina = n.id AND ne.idEgreso = ? AND e.id = n.idEmpleado";
			$registros = DB::select($consulta, [$idEgreso]);
			return $registros;
		} catch (\Throwable $e) {
			return array();
		}
	}

	function ingresosGenerales($idCalendario, $idNivel){
		try {
			$consulta = "SELECT i.id, i.folio, n.nombre AS nivel, c.nombre AS calendario, s.nombre AS sucursal, 
						 MONTHNAME(i.created_at) AS mes, 
						 DATE_FORMAT(i.created_at, '%Y-%m-%d') fecha, DATE_FORMAT(i.created_at,'%H:%i:%s')  hora,
						 ri.nombre AS rubro,
						 (CASE 
							WHEN (i.idRubro = 1 AND i.idTipo = 1) THEN 'Inscripcion'
							WHEN (i.idRubro = 1 AND i.idTipo = 2) THEN 'Abono'
							WHEN (i.idTipo = 17 OR i.referencia = 110) THEN COALESCE((SELECT CONCAT('Pago de préstamo - ', e_pr.nombre) FROM prestamoabonos pa_pr INNER JOIN prestamos pr_pr ON pr_pr.id = pa_pr.idPrestamo INNER JOIN empleados e_pr ON e_pr.id = pr_pr.idEmpleado WHERE pa_pr.idIngreso = i.id AND pa_pr.eliminado = 0 LIMIT 1), i.concepto)
							ELSE i.concepto
						  END) AS concepto,
						 fp.nombre AS forma, 
						 IF((i.idCuenta = 0 OR ISNULL(i.idCuenta)), 'Efectivo', (SELECT nombre FROM cuentas WHERE id = i.idCuenta)) as cuenta,
						 i.monto, i.activo
						FROM ingresos i, calendarios c, niveles n, sucursales s, rubros ri, formaspagos fp
						WHERE i.idCalendario = c.id AND i.idNivel = n.id AND i.idSucursal = s.id AND i.idRubro = ri.id
						AND i.idFormaPago = fp.id AND i.idCalendario = $idCalendario AND i.idNivel = $idNivel;";
			$registros = DB::select($consulta, array());
			return $registros;
		} catch (Exception $e) {
			return null;
		}
	}

	function ingresosGeneralesCalendario($idCalendario){
		try {
			$consulta = "SELECT i.id, i.folio, n.nombre AS nivel, c.nombre AS calendario, s.nombre AS sucursal, 
						 MONTHNAME(i.created_at) AS mes, 
						 DATE_FORMAT(i.created_at, '%Y-%m-%d') fecha, DATE_FORMAT(i.created_at,'%H:%i:%s')  hora,
						 ri.nombre AS rubro,
						 (CASE 
							WHEN (i.idRubro = 1 AND i.idTipo = 1) THEN 'Inscripcion'
							WHEN (i.idRubro = 1 AND i.idTipo = 2) THEN 'Abono'
							WHEN (i.idTipo = 17 OR i.referencia = 110) THEN COALESCE((SELECT CONCAT('Pago de préstamo - ', e_pr.nombre) FROM prestamoabonos pa_pr INNER JOIN prestamos pr_pr ON pr_pr.id = pa_pr.idPrestamo INNER JOIN empleados e_pr ON e_pr.id = pr_pr.idEmpleado WHERE pa_pr.idIngreso = i.id AND pa_pr.eliminado = 0 LIMIT 1), i.concepto)
							ELSE i.concepto
						  END) AS concepto,
						 fp.nombre AS forma, 
						 IF((i.idCuenta = 0 OR ISNULL(i.idCuenta)), 'Efectivo', (SELECT nombre FROM cuentas WHERE id = i.idCuenta)) as cuenta,
						 i.monto, i.activo
						FROM ingresos i, calendarios c, niveles n, sucursales s, rubros ri, formaspagos fp
						WHERE i.idCalendario = c.id AND i.idNivel = n.id AND i.idSucursal = s.id AND i.idRubro = ri.id
						AND i.idFormaPago = fp.id AND i.idCalendario = $idCalendario;";
			$registros = DB::select($consulta, array());
			return $registros;
		} catch (Exception $e) {
			return null;
		}
	}

	function traerPorcentajesFicha($idFicha){
		try {
			$consulta = "SELECT DISTINCT ep.nombre, ep.id
						FROM examenporcentajes ep, calificaciones c, seccionesporcentajes sp
						WHERE sp.idPorcentaje = ep.id AND c.idFicha = $idFicha 
						AND c.id = sp.idSeccion";
			$registros = DB::select($consulta, array());
			return $registros;
		} catch (Exception $e) {
			return null;
		}
	}

	function traerSeccionesFicha($idFicha){
		try {
			$consulta = "SELECT s.nombre, s.id 
						FROM secciones s, calificaciones c
						WHERE s.id = c.idSeccion AND c.idFicha = $idFicha AND s.valido = 0";
			$registros = DB::select($consulta, array());
			return $registros;
		} catch (Exception $e) {
			return null;
		}
	}

	function traerRespuestasSeccion($idFicha, $idExamen, $idSeccion){
		try {
			$consulta = "SELECT r.respuesta, p.respuesta AS correcta, p.pregunta, p.indice,
						IF(r.respuesta = p.respuesta, true, false) AS esCorrecta
						FROM respuestas r, preguntas p
						WHERE r.idPregunta = p.id AND r.idFicha = $idFicha AND r.idExamen = $idExamen AND 
						r.idSeccion = $idSeccion";
			$registros = DB::select($consulta, array());
			return $registros;
		} catch (Exception $e) {
			return null;
		}
	}

	function existeProspecto($celular, $apellidoPaterno, $apellidoMaterno, $nombre){
		try {
			$consulta = "SELECT * FROM prospectos where celular = '$celular' OR (nombre = '$nombre' AND apellidoPaterno = '$apellidoPaterno' AND apellidoMaterno = '$apellidoMaterno')";
            $prospecto = DB::select($consulta, array());
            return $prospecto;
		} catch (Exception $e) {
			return null;
		}
	}

	function existeSeguimiento($prospecto){
		try {
			$consulta = "SELECT * FROM seguimientos WHERE (estatus = 0 OR estatus = 1) AND idProspecto = $prospecto";
			$registro = DB::select($consulta, array());
			return $registro;
		} catch (Exception $e) {
			return null;
		}
	}

	function comisionesUsuario($mes, $year, $usuario, $esColbach){
		try {
			$consulta = "";
			if($esColbach){
				$consulta = "SELECT tp.comision as porcentaje, f.fecha, f.idNivel, c.nombre AS calendario, n.nombre AS nivel, m.nombre AS modalidad, cu.nombre AS curso, 
						s.nombre AS plantelImparticion, ca.nombre AS categoria, CONCAT(al.apellidoPaterno, ' ', al.apellidoMaterno) AS apellidos,
						al.nombre AS nombres, ac.precio AS precio,
						(SELECT SUM(monto) FROM alumnodescuentos WHERE idFicha = f.id) AS descuentos,
						(SELECT SUM(cantidad) FROM alumnodescuentos WHERE idFicha = f.id AND tipo = 1) AS cantidad,
						((ac.precio) - (SELECT SUM(monto) FROM alumnodescuentos WHERE idFicha = f.id)) AS final,
						(SELECT SUM(monto) FROM alumnoextras WHERE idFicha = f.id AND eliminado = 0) as extras,
						(SELECT SUM(monto) FROM alumnoabonos WHERE idFicha = f.id) abonos,
						(((ac.precio) - (SELECT SUM(monto) FROM alumnodescuentos WHERE idFicha = f.id)) - (SELECT SUM(monto) FROM alumnoabonos WHERE idFicha = f.id)) AS saldo
						FROM fichas f, grupos g, altacursos ac, calendarios c, niveles n, modalidades m, cursos cu, sucursales s, categorias ca,
						alumnos al, tipopagos tp
						WHERE f.idGrupo = g.id AND ac.id = g.idAltaCurso AND c.id = ac.idCalendario AND n.id = ac.idNivel 
						AND m.id = ac.idModalidad AND cu.id = ac.idCurso AND f.idSucursalImparticion = s.id AND ca.id = ac.idCategoria
						AND al.id = f.idAlumno AND tp.id = f.idTipoPago
						AND f.idUsuarioInformacion = $usuario AND MONTH(fecha) = $mes AND YEAR(fecha) = $year AND ac.idNivel = 2";
			}else{
				$consulta = "SELECT f.fecha, f.idNivel, c.nombre AS calendario, n.nombre AS nivel, m.nombre AS modalidad, cu.nombre AS curso, 
						s.nombre AS plantelImparticion, ca.nombre AS categoria, CONCAT(al.apellidoPaterno, ' ', al.apellidoMaterno) AS apellidos,
						al.nombre AS nombres, ac.precio AS precio,
						(SELECT SUM(monto) FROM alumnodescuentos WHERE idFicha = f.id AND eliminado = 0) AS descuentos,
						(SELECT SUM(cantidad) FROM alumnodescuentos WHERE idFicha = f.id AND tipo = 1 AND eliminado = 0) AS cantidad,
						((ac.precio) - (SELECT SUM(monto) FROM alumnodescuentos WHERE idFicha = f.id AND eliminado = 0)) AS final,
						(SELECT SUM(monto) FROM alumnoextras WHERE idFicha = f.id AND eliminado = 0) as extras,
						(SELECT SUM(monto) FROM alumnoabonos WHERE idFicha = f.id AND eliminado = 0) abonos,
						(((ac.precio) - (SELECT SUM(monto) FROM alumnodescuentos WHERE idFicha = f.id AND eliminado = 0)) - (SELECT SUM(monto) FROM alumnoabonos WHERE idFicha = f.id AND eliminado = 0)) AS saldo, cc.comision as porcentaje, cc.tipo as tipo
						FROM fichas f, grupos g, altacursos ac, calendarios c, niveles n, modalidades m, cursos cu, sucursales s, categorias ca, alumnos al, comisioncursos cc 
						WHERE f.idGrupo = g.id AND ac.id = g.idAltaCurso AND c.id = ac.idCalendario AND n.id = ac.idNivel 
						AND m.id = ac.idModalidad AND cu.id = ac.idCurso AND f.idSucursalImparticion = s.id AND ca.id = ac.idCategoria
						AND al.id = f.idAlumno
						AND f.idUsuarioInformacion = $usuario AND MONTH(fecha) = $mes AND YEAR(fecha) = $year AND ac.idNivel <> 2 AND cc.idCalendario = ac.idCalendario AND cc.idCurso = ac.idCurso";	
			}
			$registros = DB::select($consulta, array());
			return $registros;
		} catch (Exception $e) {
			return $e;
		}
	}

	function fichasUsuarioMes($mes, $yaer, $usuario){
		try {
			$fichas = Ficha::join('grupos', 'idGrupo', '=', 'grupos.id')->
			join('altacursos', 'grupos.idAltaCurso', '=', 'altacursos.id')->
			join('calendarios', 'altacursos.idCalendario', '=', 'calendarios.id')->
			join('niveles', 'altacursos.idNivel', '=', 'niveles.id')->
			join('cursos', 'altacursos.idCurso', '=', 'cursos.id')->
			join('alumnos', 'idAlumno', '=', 'alumnos.id')->
			join('comisioncursos', function($join){
    			$join->on('comisioncursos.idCurso', '=', 'cursos.id');
    			$join->on('comisioncursos.idCalendario', '=', 'calendarios.id');
    		})->
    		select('fichas.*')->
    		where('fichas.idUsuarioInformacion', '=', $usuario)->get();
    		return $fichas;
		} catch (Exception $e) {
			return $e;
		}
	}

	function inscritosGeneralesEstadisticas($dia, $plantel, $calendario, $subnivel, $aldia){
		try {
			if($aldia){
				$consulta = "SELECT COUNT(*) as inscritos 
				FROM fichas f, grupos g, altacursos a 
				WHERE f.fecha <= '$dia' AND f.idSucursalInscripcion = $plantel AND 
				f.idCalendario = $calendario AND a.idSubnivel = $subnivel AND 
				g.id = f.idGrupo AND g.idAltaCurso = a.id LIMIT 1";
			}else{
				$consulta = "SELECT COUNT(*) as inscritos 
				FROM fichas f, grupos g, altacursos a 
				WHERE f.idSucursalInscripcion = $plantel AND 
				f.idCalendario = $calendario AND a.idSubnivel = $subnivel AND 
				g.id = f.idGrupo AND g.idAltaCurso = a.id LIMIT 1";
			}
			
			
            $resultado = DB::select($consulta, array());
            return $resultado[0]->inscritos;
		} catch (Exception $e) {
			return $e;
		}
	}

	function inscritosMesEstadisticas($mes, $calendario, $subnivel, $aldia, $dia, $plantel){
		try {
			$consultaPlantel = (intval($plantel) === -1) ? '' : 'AND f.idSucursalInscripcion = '.$plantel;
			if($aldia){
				$consulta = "SELECT COUNT(*) as inscritos FROM fichas f, grupos g, altacursos a WHERE MONTH(f.fecha) = $mes AND f.idCalendario = $calendario AND f.idGrupo = g.id AND g.idAltacurso = a.id AND a.idSubnivel = $subnivel AND f.fecha <= '$dia' ".$consultaPlantel." LIMIT 1";
			}else{
				$consulta = "SELECT COUNT(*) as inscritos FROM fichas f, grupos g, altacursos a WHERE MONTH(f.fecha) = $mes AND f.idCalendario = $calendario AND f.idGrupo = g.id AND g.idAltacurso = a.id AND a.idSubnivel = $subnivel ".$consultaPlantel." LIMIT 1";
			}
            $resultado = DB::select($consulta, array());
            return $resultado[0]->inscritos;
		} catch (Exception $e) {
			return $e;
		}
	}

	function inscritosSemanaEstadisticas($semana, $calendario, $subnivel, $aldia, $dia, $plantel){
		try {
			$consultaPlantel = (intval($plantel) === -1) ? '' : 'AND f.idSucursalInscripcion = '.$plantel;
			if($aldia){
				$consulta = "SELECT COUNT(*) as inscritos FROM fichas f, grupos g, altacursos a WHERE f.semana = $semana AND f.idCalendario = $calendario AND f.idGrupo = g.id AND g.idAltacurso = a.id AND a.idSubnivel = $subnivel ".$consultaPlantel."  AND f.fecha <= '$dia' LIMIT 1";	
			}else{
				$consulta = "SELECT COUNT(*) as inscritos FROM fichas f, grupos g, altacursos a WHERE f.semana = $semana AND f.idCalendario = $calendario AND f.idGrupo = g.id AND g.idAltacurso = a.id AND a.idSubnivel = $subnivel ". $consultaPlantel." LIMIT 1";	
			}
            $resultado = DB::select($consulta, array());
            return $resultado[0]->inscritos;
		} catch (Exception $e) {
			return $e;
		}
	}

	function inscritosCursoEstadisticas($curso, $calendario, $subnivel, $aldia, $dia, $plantel){
		try {
			$consultaPlantel = (intval($plantel) === -1) ? '' : 'AND f.idSucursalInscripcion = '.$plantel;
			if($aldia){
				$consulta = "SELECT COUNT(*) as inscritos FROM fichas f, grupos g, altacursos a WHERE f.idGrupo = g.id AND g.idAltaCurso = a.id AND a.idCurso = $curso AND a.idCalendario = $calendario AND a.idSubnivel = $subnivel AND f.fecha <= '$dia' ".$consultaPlantel;	
			}else{
				$consulta = "SELECT COUNT(*) as inscritos FROM fichas f, grupos g, altacursos a WHERE f.idGrupo = g.id AND g.idAltaCurso = a.id AND a.idCurso = $curso AND a.idCalendario = $calendario AND a.idSubnivel = $subnivel ".$consultaPlantel;	
			}
            $resultado = DB::select($consulta, array());
            return $resultado[0]->inscritos;
		} catch (Exception $e) {
			return $e;
		}
	}

	function inscritosSexos($sexo, $calendario, $aldia, $dia, $plantel){
		try {
			$consultaPlantel = (intval($plantel) === -1) ? '' : 'AND f.idSucursalInscripcion = '.$plantel;
			if($aldia){
				$consulta = "SELECT COUNT(*) as inscritos FROM fichas f, alumnos a WHERE f.idCalendario = $calendario AND a.id = f.idAlumno AND a.idSexo = $sexo AND f.fecha <= '$dia' ".$consultaPlantel;	
			}else{
				$consulta = "SELECT COUNT(*) as inscritos FROM fichas f, alumnos a WHERE f.idCalendario = $calendario AND a.id = f.idAlumno AND a.idSexo = $sexo ".$consultaPlantel;
			}
            $resultado = DB::select($consulta, array());
            return $resultado[0]->inscritos;
		} catch (Exception $e) {
			return $e;
		}
	}

	function cursosLunesAViernesSubnivel($calendario, $calendario2, $subnivel){
		try {
			$consulta = "SELECT a.idCurso AS id, c.nombre FROM altacursos a, cursos c WHERE (idCalendario = $calendario OR idCalendario = $calendario2) AND a.idCurso = c.id AND a.idSubnivel = $subnivel AND a.idModalidad = 1 AND a.idCategoria = 1 GROUP BY idCurso, nombre";
			$resultado = DB::select($consulta, array());
			return $resultado;
		} catch (Exception $e) {
			return $e;
		}
	}

	function cursosFinesDeSemanaSubnivel($calendario, $calendario2, $subnivel){
		try {
			$consulta = "SELECT a.idCurso AS id, c.nombre FROM altacursos a, cursos c WHERE (idCalendario = $calendario OR idCalendario = $calendario2) AND a.idCurso = c.id AND a.idSubnivel = $subnivel AND a.idModalidad > 1 AND a.idModalidad < 5 AND a.idCategoria = 1 GROUP BY idCurso, nombre";
			$resultado = DB::select($consulta, array());
			return $resultado;
		} catch (Exception $e) {
			return $e;
		}
	}

	function cursosADistanciaSubnivel($calendario, $calendario2, $subnivel){
		try {
			$consulta = "SELECT a.idCurso AS id, c.nombre FROM altacursos a, cursos c WHERE (idCalendario = $calendario OR idCalendario = $calendario2) AND a.idCurso = c.id AND a.idSubnivel = $subnivel AND a.idModalidad > 1 AND a.idModalidad < 5 AND a.idCategoria = 1 GROUP BY idCurso, nombre";
			$resultado = DB::select($consulta, array());
			return $resultado;
		} catch (Exception $e) {
			return $e;
		}
	}

	function cursosOnlineSubnivel($calendario, $calendario2, $subnivel){
		try {
			$consulta = "SELECT a.idCurso AS id, c.nombre FROM altacursos a, cursos c WHERE (idCalendario = $calendario OR idCalendario = $calendario2) AND a.idCurso = c.id AND a.idSubnivel = $subnivel AND a.idModalidad > 1 AND a.idModalidad = 5 AND a.idCategoria = 3 GROUP BY idCurso, nombre";
			$resultado = DB::select($consulta, array());
			return $resultado;
		} catch (Exception $e) {
			return $e;
		}
	}

	function inscritosMediosContacto($calendario, $aldia, $dia, $plantel){
		try {
			$consultaPlantel = (intval($plantel) === -1) ? '' : 'AND f.idSucursalInscripcion = '.$plantel;
			if($aldia){
				$consulta = "SELECT m.nombre, (SELECT COUNT(*) FROM publicitarios p, fichas f WHERE idMedioContacto = m.id  AND f.idCalendario = '$calendario' AND f.id = p.idFicha AND f.fecha <= '$dia' $consultaPlantel) AS cantidad FROM publicitarios p, medioscontactos m WHERE p.idMedioContacto = m.id GROUP BY nombre, m.id ORDER BY m.id desc";
			}else{
				$consulta = "SELECT m.nombre, (SELECT COUNT(*) FROM publicitarios p, fichas f WHERE idMedioContacto = m.id  AND f.idCalendario = '$calendario' AND f.id = p.idFicha  $consultaPlantel) AS cantidad FROM publicitarios p, medioscontactos m WHERE p.idMedioContacto = m.id GROUP BY nombre, m.id ORDER BY m.id desc";
			}
			
			$resultado = DB::select($consulta, array());
			return $resultado;
		} catch (Exception $e) {
			return $e;
		}
	}

	function inscritosMotivosInscripcion($calendario, $aldia, $dia, $plantel){
		try {
			$consultaPlantel = (intval($plantel) === -1) ? '' : 'AND f.idSucursalInscripcion = '.$plantel;
			if($aldia){
				$consulta = "SELECT m.nombre, (SELECT COUNT(*) FROM publicitarios p, fichas f WHERE idMotivoInscripcion = m.id  AND f.idCalendario = '$calendario' AND f.id = p.idFicha AND f.fecha <= '$dia' $consultaPlantel) AS cantidad FROM publicitarios p, motivosinscripciones m WHERE p.idMotivoInscripcion = m.id GROUP BY nombre, m.id ORDER BY m.id desc";
			}else{
				$consulta = "SELECT m.nombre, (SELECT COUNT(*) FROM publicitarios p, fichas f WHERE idMotivoInscripcion = m.id  AND f.idCalendario = '$calendario' AND f.id = p.idFicha $consultaPlantel) AS cantidad FROM publicitarios p, motivosinscripciones m WHERE p.idMotivoInscripcion = m.id GROUP BY nombre, m.id ORDER BY m.id desc";
			}
			
			$resultado = DB::select($consulta, array());
			return $resultado;
		} catch (Exception $e) {
			return $e;
		}
	}

	function inscritosPublicitarios($calendario, $aldia, $dia, $plantel){
		try {
			$consultaPlantel = (intval($plantel) === -1) ? '' : 'AND f.idSucursalInscripcion = '.$plantel;
			if($aldia){
				$consulta = "SELECT m.nombre, (SELECT COUNT(*) FROM publicitarios p, fichas f WHERE idMedioPublicitario = m.id  AND f.idCalendario = '$calendario' AND f.id = p.idFicha AND f.fecha <= '$dia' $consultaPlantel) AS cantidad FROM publicitarios p, mediospublicitarios m WHERE p.idMedioPublicitario = m.id GROUP BY nombre, m.id ORDER BY m.id desc";
			}else{
				$consulta = "SELECT m.nombre, (SELECT COUNT(*) FROM publicitarios p, fichas f WHERE idMedioPublicitario = m.id  AND f.idCalendario = '$calendario' AND f.id = p.idFicha $consultaPlantel) AS cantidad FROM publicitarios p, mediospublicitarios m WHERE p.idMedioPublicitario = m.id GROUP BY nombre, m.id ORDER BY m.id desc";
			}
			
			$resultado = DB::select($consulta, array());
			return $resultado;
		} catch (Exception $e) {
			return $e;
		}
	}

	function inscritosVias($calendario, $aldia, $dia, $plantel){
		try {
			$consultaPlantel = (intval($plantel) === -1) ? '' : 'AND f.idSucursalInscripcion = '.$plantel;
			if($aldia){
				$consulta = "SELECT m.nombre, (SELECT COUNT(*) FROM publicitarios p, fichas f WHERE idViaPublicitaria = m.id  AND f.idCalendario = '$calendario' AND f.id = p.idFicha AND f.fecha <= '$dia' $consultaPlantel) AS cantidad FROM publicitarios p, viaspublicitarias m WHERE p.idViaPublicitaria = m.id GROUP BY nombre, m.id ORDER BY m.id desc";
			}else{
				$consulta = "SELECT m.nombre, (SELECT COUNT(*) FROM publicitarios p, fichas f WHERE idViaPublicitaria = m.id  AND f.idCalendario = '$calendario' AND f.id = p.idFicha $consultaPlantel) AS cantidad FROM publicitarios p, viaspublicitarias m WHERE p.idViaPublicitaria = m.id GROUP BY nombre, m.id ORDER BY m.id desc";
			}
			
			$resultado = DB::select($consulta, array());
			return $resultado;
		} catch (Exception $e) {
			return $e;
		}
	}

	function escuelasPrincipalesCalendario($calendario){
		try {
			$consulta = "SELECT e.id, e.nombre, COUNT(f.id) AS inscritos FROM fichas f,datosescolares d, escuelas e WHERE f.idAlumno = d.idAlumno AND d.idEscuela = e.id AND f.idCalendario = $calendario GROUP BY id, nombre ORDER BY inscritos DESC LIMIT 15";
			$resultado = DB::select($consulta, array());
			return $resultado;
		} catch (Exception $e) {
			return $e;
		}
	}

	function inscritosEscuela($escuela, $calendario, $aldia, $dia, $plantel){
		try {
			$consultaPlantel = (intval($plantel) === -1) ? '' : 'AND f.idSucursalInscripcion = '.$plantel;
			if($aldia){
				$consulta = "SELECT COUNT(f.id) AS inscritos FROM fichas f,datosescolares d, escuelas e WHERE f.idAlumno = d.idAlumno AND d.idEscuela = e.id AND f.idCalendario = $calendario AND f.fecha <= '$dia' AND e.id = $escuela $consultaPlantel LIMIT 1";
			}else{
				$consulta = "SELECT COUNT(f.id) AS inscritos FROM fichas f,datosescolares d, escuelas e WHERE f.idAlumno = d.idAlumno AND d.idEscuela = e.id AND f.idCalendario = $calendario AND e.id = $escuela $consultaPlantel LIMIT 1";
			}
            $resultado = DB::select($consulta, array());
            return $resultado[0]->inscritos;
		} catch (Exception $e) {
			return $e;
		}
	}

	function carrerasPrincipalesCalendario($calendario){
		try {
			$consulta = "SELECT c.id, c.nombre, COUNT(f.id) AS inscritos FROM fichas f, aspiraciones a, carreras c WHERE f.id = a.idFicha AND a.idCarrera = c.id AND f.idCalendario = $calendario GROUP BY id, nombre ORDER BY inscritos DESC LIMIT 15";
			$resultado = DB::select($consulta, array());
			return $resultado;
		} catch (Exception $e) {
			return null;
		}
	}

	function inscritosCarrera($carrera, $calendario, $aldia, $dia, $plantel){
		try {
			$consultaPlantel = (intval($plantel) === -1) ? '' : 'AND f.idSucursalInscripcion = '.$plantel;
			if($aldia){
				$consulta = "SELECT COUNT(f.id) AS inscritos FROM fichas f,aspiraciones a, carreras c WHERE f.id = a.idFicha AND a.idCarrera = c.id AND f.idCalendario = $calendario AND f.fecha <= '$dia' AND c.nombre = '$carrera' $consultaPlantel LIMIT 1";
			}else{
				$consulta = "SELECT COUNT(f.id) AS inscritos FROM fichas f,aspiraciones a, carreras c WHERE f.id = a.idFicha AND a.idCarrera = c.id AND f.idCalendario = $calendario AND c.nombre = '$carrera' $consultaPlantel LIMIT 1";
			}
            $resultado = DB::select($consulta, array());
            return $resultado[0]->inscritos;
		} catch (Exception $e) {
			return $e;
		}
	}

	function centrosPrincipalesCalendario($calendario){
		try {
			$consulta = "SELECT c.id, c.nombre, COUNT(f.id) AS inscritos FROM fichas f, aspiraciones a, centrosuniversitarios c WHERE f.id = a.idFicha AND a.idCentroUniversitario = c.id AND f.idCalendario = $calendario GROUP BY id, nombre ORDER BY inscritos DESC LIMIT 15";
			$resultado = DB::select($consulta, array());
			return $resultado;
		} catch (Exception $e) {
			return null;
		}
	}

	function inscritosCentro($centro, $calendario, $aldia, $dia, $plantel){
		try {
			$consultaPlantel = (intval($plantel) === -1) ? '' : 'AND f.idSucursalInscripcion = '.$plantel;
			if($aldia){
				$consulta = "SELECT COUNT(f.id) AS inscritos FROM fichas f,aspiraciones a, centrosuniversitarios c WHERE f.id = a.idFicha AND a.idCentroUniversitario = c.id AND f.idCalendario = $calendario AND f.fecha <= '$dia' AND c.id = $centro $consultaPlantel LIMIT 1";
			}else{
				$consulta = "SELECT COUNT(f.id) AS inscritos FROM fichas f,aspiraciones a, centrosuniversitarios c WHERE f.id = a.idFicha AND a.idCentroUniversitario = c.id AND f.idCalendario = $calendario AND c.id = $centro $consultaPlantel LIMIT 1";
			}
            $resultado = DB::select($consulta, array());
            return $resultado[0]->inscritos;
		} catch (Exception $e) {
			return $e;
		}
	}

	function ingresosSucursal($sucursal, $calendario, $aldia, $dia){
		try {
			if($aldia){
				$consulta = "SELECT SUM(monto) as ingreso FROM ingresos WHERE activo = 1 AND idSucursal = $sucursal AND idCalendario = $calendario AND fecha <= '$dia' LIMIT 1";
			}else{
				$consulta = "SELECT SUM(monto) as ingreso FROM ingresos WHERE activo = 1 AND idSucursal = $sucursal AND idCalendario = $calendario LIMIT 1";
			}
            $resultado = DB::select($consulta, array());
            return $resultado[0]->ingreso;
		} catch (Exception $e) {
			return $e;
		}
	}

	function ingresosMes($mes, $calendario, $aldia, $dia, $plantel){
		try {
			$consultaPlantel = (intval($plantel) === -1) ? '' : 'AND idSucursal = '.$plantel;
			if($aldia){
				$consulta = "SELECT SUM(monto) as ingreso FROM ingresos WHERE activo = 1 AND MONTH(fecha) = $mes AND idCalendario = $calendario AND fecha <= '$dia' $consultaPlantel LIMIT 1";
			}else{
				$consulta = "SELECT SUM(monto) as ingreso FROM ingresos WHERE activo = 1 AND MONTH(fecha) = $mes AND idCalendario = $calendario $consultaPlantel LIMIT 1";
			}
            $resultado = DB::select($consulta, array());
            return $resultado[0]->ingreso;
		} catch (Exception $e) {
			return $e;
		}
	}

	function ingresosModalidad($modalidad, $calendario, $aldia, $dia, $plantel){
		try {
			$consultaPlantel = (intval($plantel) === -1) ? '' : 'AND i.idSucursal = '.$plantel;
			if($aldia){
				$consulta = "SELECT SUM(i.monto) as ingreso FROM ingresos i, alumnoabonos a, fichas f, grupos g, altacursos c WHERE i.id = a.idIngreso AND a.idFicha = f.id AND g.id = f.idGrupo AND g.idAltaCurso = c.id AND c.idModalidad = $modalidad AND c.idCalendario = $calendario AND i.fecha <= '$dia' $consultaPlantel LIMIT 1";
			}else{
				$consulta = "SELECT SUM(i.monto) as ingreso FROM ingresos i, alumnoabonos a, fichas f, grupos g, altacursos c WHERE i.id = a.idIngreso AND a.idFicha = f.id AND g.id = f.idGrupo AND g.idAltaCurso = c.id AND c.idModalidad = $modalidad AND c.idCalendario = $calendario $consultaPlantel LIMIT 1";
			}
            $resultado = DB::select($consulta, array());
            return $resultado[0]->ingreso;
		} catch (Exception $e) {
			return $e;
		}
	}

	function ingresosCurso($curso, $calendario, $aldia, $dia, $plantel, $modalidad){
		try {
			$consultaPlantel = (intval($plantel) === -1) ? '' : 'AND i.idSucursal = '.$plantel;
			$consultaModalidad = ($modalidad) ? 'AND c.idModalidad = 1' : 'AND c.idModalidad > 1 AND c.idModalidad < 5';
			if($aldia){
				$consulta = "SELECT SUM(i.monto) as ingreso FROM ingresos i, alumnoabonos a, fichas f, grupos g, altacursos c WHERE i.id = a.idIngreso AND a.idFicha = f.id AND g.id = f.idGrupo AND g.idAltaCurso = c.id AND c.idCurso = $curso AND c.idCalendario = $calendario AND i.fecha <= '$dia' $consultaPlantel $consultaModalidad LIMIT 1";
			}else{
				$consulta = "SELECT SUM(i.monto) as ingreso FROM ingresos i, alumnoabonos a, fichas f, grupos g, altacursos c WHERE i.id = a.idIngreso AND a.idFicha = f.id AND g.id = f.idGrupo AND g.idAltaCurso = c.id AND c.idCurso = $curso AND c.idCalendario = $calendario $consultaPlantel $consultaModalidad LIMIT 1";
			}
            $resultado = DB::select($consulta, array());
            return $resultado[0]->ingreso;
		} catch (Exception $e) {
			return $e;
		}
	}

	function saldoActualPlantel($sucursal, $aldia, $dia, $calendario){
		try {
			$consultaAD = ($aldia) ? "AND f.fecha = '$dia'" : '';
			$consulta = "SELECT 
            (
                IF(
                    (SELECT SUM(monto) FROM alumnocargos WHERE idFicha = f.id LIMIT 1) IS NULL, 0, (SELECT SUM(monto) FROM alumnocargos WHERE idFicha = f.id AND eliminado = 0 LIMIT 1)
                ) -
                IF(
                    (SELECT SUM(monto) FROM alumnoabonos WHERE idFicha = f.id LIMIT 1) IS NULL, 0, (SELECT SUM(monto) FROM alumnoabonos WHERE idFicha = f.id AND eliminado = 0 LIMIT 1)
                ) -
                IF(
                    (SELECT SUM(monto) FROM alumnodescuentos WHERE idFicha = f.id LIMIT 1) IS NULL, 0, (SELECT SUM(monto) FROM alumnodescuentos WHERE idFicha = f.id AND eliminado = 0 LIMIT 1)
                ) +
                IF(
                    (SELECT SUM(monto) FROM alumnodevoluciones WHERE idFicha = f.id LIMIT 1) IS NULL, 0, (SELECT SUM(monto) FROM alumnodevoluciones WHERE idFicha = f.id AND eliminado = 0 LIMIT 1)
                ) -
                IF(
                    (SELECT SUM(monto) FROM alumnoextras WHERE idFicha = f.id LIMIT 1) IS NULL, 0, (SELECT SUM(monto) FROM alumnoextras WHERE idFicha = f.id AND eliminado = 0 LIMIT 1)
                )
            ) as saldo
        	FROM fichas f
       		WHERE f.idSucursalImparticion = $sucursal AND f.idCalendario = $calendario $consultaAD";
       		$fichas = DB::select($consulta, array());
           	$saldo = 0;
           	foreach ($fichas as $ficha) {
           		$saldo = $saldo + floatval($ficha->saldo);
           	}
            return $saldo;
		} catch (Exception $e) {
			return $e;
		}
	}

	function saldoActualPlantelCurso($sucursal, $aldia, $dia, $calendario, $curso){
		try {
			$consultaAD = ($aldia) ? "AND f.fecha = '$dia'" : '';
			$consultaPlantel = (intval($sucursal) === -1) ? "" : "f.idSucursalImparticion = $sucursal";
			
			$consulta = "SELECT 
            (
                IF(
                    (SELECT SUM(monto) FROM alumnocargos WHERE idFicha = f.id LIMIT 1) IS NULL, 0, (SELECT SUM(monto) FROM alumnocargos WHERE idFicha = f.id AND eliminado = 0 LIMIT 1)
                ) -
                IF(
                    (SELECT SUM(monto) FROM alumnoabonos WHERE idFicha = f.id LIMIT 1) IS NULL, 0, (SELECT SUM(monto) FROM alumnoabonos WHERE idFicha = f.id AND eliminado = 0 LIMIT 1)
                ) -
                IF(
                    (SELECT SUM(monto) FROM alumnodescuentos WHERE idFicha = f.id LIMIT 1) IS NULL, 0, (SELECT SUM(monto) FROM alumnodescuentos WHERE idFicha = f.id AND eliminado = 0 LIMIT 1)
                ) +
                IF(
                    (SELECT SUM(monto) FROM alumnodevoluciones WHERE idFicha = f.id LIMIT 1) IS NULL, 0, (SELECT SUM(monto) FROM alumnodevoluciones WHERE idFicha = f.id AND eliminado = 0 LIMIT 1)
                ) -
                IF(
                    (SELECT SUM(monto) FROM alumnoextras WHERE idFicha = f.id LIMIT 1) IS NULL, 0, (SELECT SUM(monto) FROM alumnoextras WHERE idFicha = f.id AND eliminado = 0 LIMIT 1)
                )
            ) as saldo
        	FROM fichas f, grupos g, altacursos a
       		WHERE f.idGrupo = g.id AND g.idAltaCurso = a.id AND f.idCalendario = $calendario AND a.idCurso = $curso $consultaAD $consultaPlantel";
       		$fichas = DB::select($consulta, array());
           	$saldo = 0;
           	foreach ($fichas as $ficha) {
           		$saldo = $saldo + floatval($ficha->saldo);
           	}
            return $saldo;
		} catch (Exception $e) {
			return $e;
		}
	}

	function obtenerPuntajePAALectura($aciertos){
		try {
			switch ($aciertos) {
				case '1':
					return 208;
					break;
				case '2':
					return 217;
					break;
				case '3':
					return 225;
					break;
				case '4':
					return 234;
					break;
				case '5':
					return 242;
					break;
				case '6':
					return 251;
					break;
				case '7':
					return 259;
					break;
				case '8':
					return 268;
					break;
				case '9':
					return 276;
					break;
				case '10':
					return 284;
					break;
				case '11':
					return 293;
					break;
				case '12':
					return 301;
					break;
				case '13':
					return 310;
					break;
				case '14':
					return 318;
					break;
				case '15':
					return 326;
					break;
				case '16':
					return 335;
					break;
				case '17':
					return 343;
					break;
				case '18':
					return 352;
					break;
				case '19':
					return 360;
					break;
				case '20':
					return 363;
					break;
				case '21':
					return 377;
					break;
				case '22':
					return 385;
					break;
				case '23':
					return 394;
					break;
				case '24':
					return 402;
					break;
				case '25':
					return 411;
					break;
				case '26':
					return 419;
					break;
				case '27':
					return 428;
					break;
				case '28':
					return 436;
					break;
				case '29':
					return 445;
					break;
				case '30':
					return 453;
					break;
				case '31':
					return 462;
					break;
				case '32':
					return 470;
					break;
				case '33':
					return 479;
					break;
				case '34':
					return 487;
					break;
				case '35':
					return 495;
					break;
				case '36':
					return 504;
					break;
				case '37':
					return 512;
					break;
				case '38':
					return 521;
					break;
				case '39':
					return 529;
					break;
				case '40':
					return 538;
					break;
				case '41':
					return 546;
					break;
				case '42':
					return 554;
					break;
				case '43':
					return 563;
					break;
				case '44':
					return 571;
					break;
				case '45':
					return 580;
					break;
				case '46':
					return 588;
					break;
				case '47':
					return 596;
					break;
				case '48':
					return 605;
					break;
				case '49':
					return 613;
					break;
				case '50':
					return 621;
					break;
				case '51':
					return 630;
					break;
				case '52':
					return 638;
					break;
				case '53':
					return 647;
					break;
				case '54':
					return 655;
					break;
				case '55':
					return 663;
					break;
				case '56':
					return 672;
					break;
				case '57':
					return 681;
					break;
				case '58':
					return 689;
					break;
				case '59':
					return 698;
					break;
				case '60':
					return 707;
					break;
				case '61':
					return 715;
					break;
				case '62':
					return 724;
					break;
				case '63':
					return 733;
					break;
				case '64':
					return 742;
					break;
				case '65':
					return 752;
					break;
				case '66':
					return 761;
					break;
				case '67':
					return 771;
					break;
				case '68':
					return 780;
					break;
				case '69':
					return 790;
					break;
				case '70':
					return 800;
					break;
				default:
					// code...
					break;
			}
		} catch (Exception $e) {
			return null;
		}
	}

	function obtenerPuntajePAAMatematicas($aciertos){
		try {
			switch ($aciertos) {
				case '1':
					return 205;
					break;
				case '2':
					return 212;
					break;
				case '3':
					return 222;
					break;
				case '4':
					return 232;
					break;
				case '5':
					return 245;
					break;
				case '6':
					return 258;
					break;
				case '7':
					return 271;
					break;
				case '8':
					return 285;
					break;
				case '9':
					return 300;
					break;
				case '10':
					return 315;
					break;
				case '11':
					return 330;
					break;
				case '12':
					return 342;
					break;
				case '13':
					return 360;
					break;
				case '14':
					return 375;
					break;
				case '15':
					return 390;
					break;
				case '16':
					return 405;
					break;
				case '17':
					return 419;
					break;
				case '18':
					return 434;
					break;
				case '19':
					return 449;
					break;
				case '20':
					return 463;
					break;
				case '21':
					return 477;
					break;
				case '22':
					return 491;
					break;
				case '23':
					return 504;
					break;
				case '24':
					return 518;
					break;
				case '25':
					return 530;
					break;
				case '26':
					return 543;
					break;
				case '27':
					return 555;
					break;
				case '28':
					return 566;
					break;
				case '29':
					return 577;
					break;
				case '30':
					return 588;
					break;
				case '31':
					return 598;
					break;
				case '32':
					return 608;
					break;
				case '33':
					return 617;
					break;
				case '34':
					return 626;
					break;
				case '35':
					return 634;
					break;
				case '36':
					return 642;
					break;
				case '37':
					return 650;
					break;
				case '38':
					return 658;
					break;
				case '39':
					return 665;
					break;
				case '40':
					return 673;
					break;
				case '41':
					return 680;
					break;
				case '42':
					return 688;
					break;
				case '43':
					return 696;
					break;
				case '44':
					return 704;
					break;
				case '45':
					return 712;
					break;
				case '46':
					return 721;
					break;
				case '47':
					return 730;
					break;
				case '48':
					return 738;
					break;
				case '49':
					return 749;
					break;
				case '50':
					return 759;
					break;
				case '51':
					return 769;
					break;
				case '52':
					return 778;
					break;
				case '53':
					return 787;
					break;
				case '54':
					return 795;
					break;
				case '55':
					return 800;
					break;
				default:
					break;
			}
		} catch (Exception $e) {
			return null;
		}
	}
?>