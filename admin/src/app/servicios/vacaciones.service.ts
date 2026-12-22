import { Injectable } from '@angular/core';
import { HttpClient, HttpHeaders } from '@angular/common/http';
import { map } from 'rxjs';
import { GeneralesService } from './generales.service';
import { environment } from '../../environments/environment';

@Injectable({
  providedIn: 'root'
})
export class VacacionesService {
  constructor(private http: HttpClient, private generales: GeneralesService) { }

  get headers(): HttpHeaders {
    return new HttpHeaders({
      'Content-Type': 'application/json',
      Authorization: 'bearer ' + localStorage.getItem('token')
    });
  }

  uri = environment.url + 'vacaciones/';

  mostrar() {
    const url = this.uri + 'mostrar';
    return this.http.get(url, { headers: this.headers }).pipe(map(respuesta => respuesta));
  }

  nuevo(body: any) {
    const url = this.uri + 'nuevo';
    return this.http.post(url, body, { headers: this.headers }).pipe(map(respuesta => respuesta));
  }

  eliminar(body: any) {
    const url = this.uri + 'eliminar';
    return this.http.post(url, body, { headers: this.headers }).pipe(map(respuesta => respuesta));
  }

  reset(body: { idEmpleado: number | string, fechaCorte: string, diasPendientes: number, observaciones?: string, fechaIngreso?: string }) {
    const url = this.uri + 'reset';
    return this.http.post(url, body, { headers: this.headers }).pipe(map(respuesta => respuesta));
  }

  /**
   * Tabulador Oficial de Vacaciones (Ley Federal del Trabajo / Reforma Vacaciones Dignas México)
   * 1 año  => 12 días
   * 2 años => 14 días
   * 3 años => 16 días
   * 4 años => 18 días
   * 5 años => 20 días
   * 6 a 10 años => 22 días
   * 11 a 15 años => 24 días
   * 16 a 20 años => 26 días
   * 21 a 25 años => 28 días
   * 26 a 30 años => 30 días
   * 31 a 35 años => 32 días
   */
  obtenerTabulador() {
    return [
      { anios: '1 año', dias: 12 },
      { anios: '2 años', dias: 14 },
      { anios: '3 años', dias: 16 },
      { anios: '4 años', dias: 18 },
      { anios: '5 años', dias: 20 },
      { anios: '6 a 10 años', dias: 22 },
      { anios: '11 a 15 años', dias: 24 },
      { anios: '16 a 20 años', dias: 26 },
      { anios: '21 a 25 años', dias: 28 },
      { anios: '26 a 30 años', dias: 30 },
      { anios: '31 a 35 años', dias: 32 }
    ];
  }

  obtenerDiasPorAntiguedad(anios: number): number {
    if (anios <= 0) return 0;
    if (anios === 1) return 12;
    if (anios === 2) return 14;
    if (anios === 3) return 16;
    if (anios === 4) return 18;
    if (anios === 5) return 20;
    if (anios >= 6 && anios <= 10) return 22;
    if (anios >= 11 && anios <= 15) return 24;
    if (anios >= 16 && anios <= 20) return 26;
    if (anios >= 21 && anios <= 25) return 28;
    if (anios >= 26 && anios <= 30) return 30;
    if (anios >= 31 && anios <= 35) return 32;
    return 32 + (Math.floor((anios - 35) / 5) * 2);
  }

  calcularDiasCorresponden(fechaIngresoStr: string): { aniosAntiguedad: number, diasVacaciones: number } {
    if (!fechaIngresoStr) return { aniosAntiguedad: 0, diasVacaciones: 0 };
    const fechaIngreso = new Date(fechaIngresoStr + 'T00:00:00');
    const hoy = new Date();
    
    let anios = hoy.getFullYear() - fechaIngreso.getFullYear();
    const m = hoy.getMonth() - fechaIngreso.getMonth();
    if (m < 0 || (m === 0 && hoy.getDate() < fechaIngreso.getDate())) {
      anios--;
    }
    if (anios <= 0) {
      return { aniosAntiguedad: 0, diasVacaciones: 0 };
    }

    return { aniosAntiguedad: anios, diasVacaciones: this.obtenerDiasPorAntiguedad(anios) };
  }

  /**
   * Calcula los periodos anuales de un empleado, las solicitudes de su año actual
   * y los días disponibles, respetando el último corte/reset si existe.
   */
  calcularBalanceCompleto(fechaIngresoStr: string, todasLasSolicitudes: any[], ultimoCorte: any = null) {
    const solicitudesValidas = (todasLasSolicitudes || []).filter(
      s => s && s.eliminado != 1 && s.estatus !== 'Rechazado' && !!s.fechaInicio
    );

    if (!fechaIngresoStr && !ultimoCorte) {
      return {
        fechaIngreso: null,
        aniosCumplidos: 0,
        tieneCorte: false,
        corte: null,
        diasGeneradosPostCorte: 0,
        periodoActual: null,
        periodos: [],
        diasPendientesAnteriores: 0,
        diasDisponibles: 0,
        solicitudesActuales: []
      };
    }

    const ahora = new Date();
    const hoy = new Date(ahora.getFullYear(), ahora.getMonth(), ahora.getDate());

    let yIngreso = 0, mIngreso = 0, dIngreso = 1;
    let tieneFechaIngreso = false;
    if (fechaIngresoStr && /^\d{4}-\d{2}-\d{2}/.test(fechaIngresoStr)) {
      const partes = fechaIngresoStr.substring(0, 10).split('-');
      yIngreso = parseInt(partes[0], 10);
      mIngreso = parseInt(partes[1], 10) - 1;
      dIngreso = parseInt(partes[2], 10);
      tieneFechaIngreso = yIngreso >= 1950;
    }

    let aniosCumplidos = 0;
    let fechaInicioPeriodoActual: Date = hoy;
    let fechaFinPeriodoActual: Date = new Date(hoy.getFullYear() + 1, hoy.getMonth(), hoy.getDate());
    let diasTabuladorActual = 0;

    if (tieneFechaIngreso) {
      const fechaAniversarioEsteAnio = new Date(hoy.getFullYear(), mIngreso, dIngreso);
      let anioInicioPeriodo = hoy >= fechaAniversarioEsteAnio ? hoy.getFullYear() : hoy.getFullYear() - 1;
      if (anioInicioPeriodo < yIngreso) {
        anioInicioPeriodo = yIngreso;
      }

      fechaInicioPeriodoActual = new Date(anioInicioPeriodo, mIngreso, dIngreso);
      fechaFinPeriodoActual = new Date(anioInicioPeriodo + 1, mIngreso, dIngreso);
      aniosCumplidos = Math.max(0, anioInicioPeriodo - yIngreso);
      diasTabuladorActual = aniosCumplidos >= 1 ? this.obtenerDiasPorAntiguedad(aniosCumplidos) : 0;
    }

    // MODO CON CORTE / RESET
    if (ultimoCorte && ultimoCorte.fechaCorte) {
      const fechaCorteStr = String(ultimoCorte.fechaCorte).substring(0, 10);
      const fechaCorte = new Date(fechaCorteStr + 'T00:00:00');
      const diasCorte = Math.max(0, parseInt(ultimoCorte.diasPendientes, 10) || 0);

      let diasGeneradosPostCorte = 0;
      const periodos: any[] = [];

      if (tieneFechaIngreso) {
        let n = 1;
        while (n <= 60) {
          const pInicio = new Date(yIngreso + n - 1, mIngreso, dIngreso);
          const pFin = new Date(yIngreso + n, mIngreso, dIngreso);
          if (pFin > hoy) {
            break;
          }
          if (pFin > fechaCorte) {
            const diasPeriodo = this.obtenerDiasPorAntiguedad(n);
            diasGeneradosPostCorte += diasPeriodo;
            periodos.push({
              anioInicio: yIngreso + n - 1,
              anioFin: yIngreso + n,
              fechaInicio: pInicio,
              fechaFin: pFin,
              fechaInicioStr: this.formatearFechaIso(pInicio),
              fechaFinStr: this.formatearFechaIso(pFin),
              etiqueta: `${this.formatearFechaCorta(pInicio)} - ${this.formatearFechaCorta(pFin)}`,
              aniosCumplidos: n,
              diasTabulador: diasPeriodo,
              esPeriodoActual: false
            });
          }
          n++;
        }
      }

      // Solicitudes visibles después de la fecha de corte (incluye rechazadas en tabla, pero solo descuenta válidas)
      const solicitudesPostCorteVisibles = (todasLasSolicitudes || []).filter(s => {
        if (!s || s.eliminado == 1 || !s.fechaInicio) return false;
        const f = new Date(String(s.fechaInicio).substring(0, 10) + 'T00:00:00');
        return f > fechaCorte;
      });

      const solicitudesPostCorteValidas = solicitudesValidas.filter(s => {
        const f = new Date(String(s.fechaInicio).substring(0, 10) + 'T00:00:00');
        return f > fechaCorte;
      });

      const diasTomadosPostCorte = solicitudesPostCorteValidas.reduce(
        (acc, s) => acc + (parseInt(s.diasEfectivos, 10) || 0), 0
      );

      const diasDisponibles = Math.max(0, (diasCorte + diasGeneradosPostCorte) - diasTomadosPostCorte);

      return {
        fechaIngreso: fechaIngresoStr,
        aniosCumplidos,
        tieneCorte: true,
        corte: {
          ...ultimoCorte,
          fechaCorteStr,
          fechaCorteLegible: this.formatearFechaCorta(fechaCorte),
          diasPendientes: diasCorte
        },
        diasGeneradosPostCorte,
        periodoActual: {
          inicio: fechaInicioPeriodoActual,
          fin: fechaFinPeriodoActual,
          inicioStr: this.formatearFechaIso(fechaInicioPeriodoActual),
          finStr: this.formatearFechaIso(fechaFinPeriodoActual),
          inicioLegible: this.formatearFechaCorta(fechaInicioPeriodoActual),
          finLegible: this.formatearFechaCorta(fechaFinPeriodoActual),
          proximaRenovacion: this.formatearFechaCorta(fechaFinPeriodoActual),
          diasTabulador: diasTabuladorActual,
          diasPendientesAnteriores: diasCorte + diasGeneradosPostCorte,
          diasTomados: diasTomadosPostCorte,
          diasDisponibles,
          solicitudes: solicitudesPostCorteValidas
        },
        periodos,
        diasPendientesAnteriores: diasCorte + diasGeneradosPostCorte,
        diasDisponibles,
        solicitudesActuales: solicitudesPostCorteVisibles
      };
    }

    // MODO SIN CORTE (cálculo corregido: solo años cumplidos, sin duplicar año en curso y sin contar rechazadas)
    const periodos: any[] = [];
    let totalGeneradosAnteriores = 0;

    if (tieneFechaIngreso && aniosCumplidos >= 1) {
      for (let n = 1; n <= aniosCumplidos; n++) {
        const pInicio = new Date(yIngreso + n - 1, mIngreso, dIngreso);
        const pFin = new Date(yIngreso + n, mIngreso, dIngreso);
        const esUltimoCumplido = (n === aniosCumplidos);
        const diasPeriodo = this.obtenerDiasPorAntiguedad(n);

        if (!esUltimoCumplido) {
          totalGeneradosAnteriores += diasPeriodo;
        }

        periodos.push({
          anioInicio: yIngreso + n - 1,
          anioFin: yIngreso + n,
          fechaInicio: pInicio,
          fechaFin: pFin,
          fechaInicioStr: this.formatearFechaIso(pInicio),
          fechaFinStr: this.formatearFechaIso(pFin),
          etiqueta: `${this.formatearFechaCorta(pInicio)} - ${this.formatearFechaCorta(pFin)}`,
          aniosCumplidos: n,
          diasTabulador: diasPeriodo,
          esPeriodoActual: esUltimoCumplido
        });
      }
    }

    const solicitudesActualesVisibles = (todasLasSolicitudes || []).filter(s => {
      if (!s || s.eliminado == 1 || !s.fechaInicio) return false;
      const f = new Date(String(s.fechaInicio).substring(0, 10) + 'T00:00:00');
      return f >= fechaInicioPeriodoActual && f < fechaFinPeriodoActual;
    });

    const solicitudesActualesValidas = solicitudesValidas.filter(s => {
      const f = new Date(String(s.fechaInicio).substring(0, 10) + 'T00:00:00');
      return f >= fechaInicioPeriodoActual && f < fechaFinPeriodoActual;
    });

    const diasTomadosActual = solicitudesActualesValidas.reduce(
      (acc, s) => acc + (parseInt(s.diasEfectivos, 10) || 0), 0
    );

    const diasTomadosAnteriores = solicitudesValidas
      .filter(s => new Date(String(s.fechaInicio).substring(0, 10) + 'T00:00:00') < fechaInicioPeriodoActual)
      .reduce((acc, s) => acc + (parseInt(s.diasEfectivos, 10) || 0), 0);

    const diasPendientesAnteriores = Math.max(0, totalGeneradosAnteriores - diasTomadosAnteriores);
    const totalGenerados = totalGeneradosAnteriores + diasTabuladorActual;
    const totalTomados = diasTomadosAnteriores + diasTomadosActual;
    const diasDisponibles = Math.max(0, totalGenerados - totalTomados);

    return {
      fechaIngreso: fechaIngresoStr,
      aniosCumplidos,
      tieneCorte: false,
      corte: null,
      diasGeneradosPostCorte: 0,
      periodoActual: {
        inicio: fechaInicioPeriodoActual,
        fin: fechaFinPeriodoActual,
        inicioStr: this.formatearFechaIso(fechaInicioPeriodoActual),
        finStr: this.formatearFechaIso(fechaFinPeriodoActual),
        inicioLegible: this.formatearFechaCorta(fechaInicioPeriodoActual),
        finLegible: this.formatearFechaCorta(fechaFinPeriodoActual),
        proximaRenovacion: this.formatearFechaCorta(fechaFinPeriodoActual),
        diasTabulador: diasTabuladorActual,
        diasPendientesAnteriores,
        diasTomados: diasTomadosActual,
        diasDisponibles,
        solicitudes: solicitudesActualesValidas
      },
      periodos,
      diasPendientesAnteriores,
      diasDisponibles,
      solicitudesActuales: solicitudesActualesVisibles
    };
  }

  formatearFechaIso(f: Date): string {
    const yyyy = f.getFullYear();
    const mm = String(f.getMonth() + 1).padStart(2, '0');
    const dd = String(f.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
  }

  formatearFechaCorta(f: Date): string {
    const meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    return `${f.getDate()} de ${meses[f.getMonth()]} ${f.getFullYear()}`;
  }

  cambiarEstatus(body: { id: number | string, estatus: string, motivoRechazo?: string, idEmpleado?: any }) {
    const url = this.uri + 'cambiar-estatus';
    const payload = {
      ...body,
      idEmpleado: body.idEmpleado || localStorage.getItem('idEmpleado')
    };
    return this.http.post(url, payload, { headers: this.headers }).pipe(map(respuesta => respuesta));
  }

  obtenerNotificaciones(idEmpleado?: any, idTipoUsuario?: any) {
    const url = this.uri + 'notificaciones';
    let params: any = {};
    if (idEmpleado) params.idEmpleado = idEmpleado;
    if (idTipoUsuario) params.idTipoUsuario = idTipoUsuario;
    return this.http.get(url, { headers: this.headers, params }).pipe(map(respuesta => respuesta));
  }

  marcarLeida(id: any, rol: 'jefe' | 'empleado', idEmpleado?: any) {
    const url = this.uri + 'marcar-leida';
    return this.http.post(url, { id, rol, idEmpleado }, { headers: this.headers }).pipe(map(respuesta => respuesta));
  }
}
