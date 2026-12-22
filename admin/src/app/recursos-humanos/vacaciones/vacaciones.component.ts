import { Component, OnInit } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { datatableConfig } from '../../interfaces/tables.interface';
import { GeneralesService } from '../../servicios/generales.service';
import { VacacionesService } from '../../servicios/vacaciones.service';
import { EmpleadosService } from '../../servicios/empleados.service';

interface DiaMes {
  numero: number | null;
  fechaStr: string | null;
  esVacacion: boolean;
  esDescanso: boolean;
}

interface CalendarioMes {
  nombreMes: string;
  anio: number;
  diasSemana: string[];
  semanas: DiaMes[][];
}

@Component({
  selector: 'app-vacaciones',
  templateUrl: './vacaciones.component.html',
  styleUrl: './vacaciones.component.css'
})
export class VacacionesComponent implements OnInit {
  configuracion: datatableConfig = {
    alias: ['Fecha Inicio', 'Fecha Fin', 'Días Efectivos', 'Días Naturales', 'Jefe Inmediato', 'Estatus'],
    encabezados: ['fechaInicio', 'fechaFin', 'diasEfectivos', 'diasNaturales', 'jefeInmediato', 'estatus'],
    busqueda: true
  };

  datos: any[] = [];
  datosMostrados: any[] = [];
  empleados: any[] = [];
  cortes: any[] = [];
  cortesEmpleado: any[] = [];
  puedeResetear = false;
  tabulador: any[] = [];
  cargando = false;
  seleccion: any;
  vistaModal = '';
  vistaActual: 'solicitudes' | 'tabulador' = 'solicitudes';
  idEmpleadoLogueado: any = null;
  solicitudTraslapada: any = null;

  // Formulario Reset / Corte de Vacaciones (solo acceso RH)
  formReset = {
    fechaCorte: '',
    diasPendientes: 0,
    fechaIngreso: '',
    observaciones: ''
  };
  previewResetBalance: any = null;

  // Empleado Seleccionado y Balance
  empleadoSeleccionado: any = null;
  balanceEmpleado: any = null;
  filtroPeriodo: 'actual' | 'todos' = 'actual';

  // Buscador con autocompletado de empleados
  filtroTextoEmpleado = '';
  mostrarDropdownEmpleados = false;
  empleadosFiltrados: any[] = [];

  // Buscador con autocompletado de jefe inmediato
  filtroTextoJefe = '';
  mostrarDropdownJefe = false;
  jefesFiltrados: any[] = [];
  jefeSeleccionado: any = null;

  // Formulario Solicitud
  formSolicitud = {
    idEmpleado: '',
    empleadoObj: null as any,
    jefeInmediato: '',
    fechaInicio: '',
    fechaFin: '',
    diasDescanso: {
      lunes: false,
      martes: false,
      miercoles: false,
      jueves: false,
      viernes: false,
      sabado: true,
      domingo: true
    },
    observaciones: ''
  };

  // Cálculo
  antiguedadAnios = 0;
  diasTabulador = 0;
  diasNaturales = 0;
  diasEfectivos = 0;
  diasDescansoConteo = 0;
  textoPeriodo = '';
  calendariosPeriodo: CalendarioMes[] = [];

  // Objeto para imprimir
  solicitudImpresion: any = null;

  diasSemanaNombres = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
  mesesNombres = [
    'ENERO', 'FEBRERO', 'MARZO', 'ABRIL', 'MAYO', 'JUNIO', 
    'JULIO', 'AGOSTO', 'SEPTIEMBRE', 'OCTUBRE', 'NOVIEMBRE', 'DICIEMBRE'
  ];

  constructor(
    public generales: GeneralesService,
    private vacacionesService: VacacionesService,
    private empleadosService: EmpleadosService,
    private route: ActivatedRoute,
    private router: Router
  ) {}

  ngOnInit(): void {
    this.idEmpleadoLogueado = localStorage.getItem('idEmpleado');
    this.tabulador = this.vacacionesService.obtenerTabulador();
    this.mostrar();
  }

  mostrar() {
    this.cargando = true;
    this.vacacionesService.mostrar().subscribe(
      (respuesta: any) => {
        this.cargando = false;
        this.datos = respuesta.datos || [];
        this.empleados = respuesta.empleados || [];
        this.cortes = respuesta.cortes || [];
        this.puedeResetear = !!respuesta.puedeResetear;
        this.empleadosFiltrados = [...this.empleados];
        this.jefesFiltrados = [...this.empleados];

        // Escuchar parámetros de ruta (ej: /admin/vacaciones/:id)
        this.route.params.subscribe(params => {
          const empId = params ? params['id'] : null;
          if (empId && this.empleados.length > 0) {
            const emp = this.empleados.find(e => e.id == empId);
            if (emp) {
              this.seleccionarEmpleado(emp, false);
              return;
            }
          }

          // Fallback a queryParams (?idEmpleado=...)
          const qId = this.route.snapshot.queryParams['idEmpleado'];
          if (qId && this.empleados.length > 0) {
            const emp = this.empleados.find(e => e.id == qId);
            if (emp) {
              this.seleccionarEmpleado(emp, false);
              return;
            }
          }

          this.actualizarDatosMostrados();
        });
      },
      error => {
        this.cargando = false;
        this.generales.interpretarError(error);
      }
    );
  }

  // --- BUSCADOR Y AUTOCOMPLETADO DE EMPLEADOS ---

  filtrarEmpleados() {
    const busqueda = (this.filtroTextoEmpleado || '').toLowerCase().trim();
    if (!busqueda) {
      this.empleadosFiltrados = [...this.empleados];
    } else {
      this.empleadosFiltrados = this.empleados.filter(e => {
        const nombre = (e.nombre || '').toLowerCase();
        const puesto = (e.puesto || '').toLowerCase();
        const depto = (e.departamento || '').toLowerCase();
        const sucursal = (e.sucursal || '').toLowerCase();
        return nombre.includes(busqueda) || puesto.includes(busqueda) || depto.includes(busqueda) || sucursal.includes(busqueda);
      });
    }
    this.mostrarDropdownEmpleados = true;
  }

  seleccionarEmpleado(emp: any, cambiarRuta: boolean = true) {
    this.empleadoSeleccionado = emp;
    this.filtroTextoEmpleado = emp.nombre;
    this.mostrarDropdownEmpleados = false;
    this.filtroPeriodo = 'actual';
    this.calcularBalanceEmpleado();

    if (cambiarRuta) {
      this.router.navigate(['admin/vacaciones', emp.id]);
    }
  }

  limpiarSeleccionEmpleado() {
    this.empleadoSeleccionado = null;
    this.balanceEmpleado = null;
    this.filtroTextoEmpleado = '';
    this.empleadosFiltrados = [...this.empleados];
    this.mostrarDropdownEmpleados = false;
    this.datosMostrados = [];
    this.router.navigate(['admin/vacaciones']);
  }

  irAEmpleados() {
    this.router.navigate(['admin/empleados']);
  }

  onBlurDropdown() {
    setTimeout(() => {
      this.mostrarDropdownEmpleados = false;
    }, 250);
  }

  // --- BUSCADOR Y AUTOCOMPLETADO DE JEFE INMEDIATO ---

  filtrarJefes() {
    const busqueda = (this.filtroTextoJefe || '').toLowerCase().trim();
    if (!busqueda) {
      this.jefesFiltrados = [...this.empleados];
    } else {
      this.jefesFiltrados = this.empleados.filter(e => {
        const nombre = (e.nombre || '').toLowerCase();
        const puesto = (e.puesto || '').toLowerCase();
        const depto = (e.departamento || '').toLowerCase();
        const sucursal = (e.sucursal || '').toLowerCase();
        return nombre.includes(busqueda) || puesto.includes(busqueda) || depto.includes(busqueda) || sucursal.includes(busqueda);
      });
    }
    this.mostrarDropdownJefe = true;
  }

  seleccionarJefe(emp: any) {
    this.jefeSeleccionado = emp;
    this.filtroTextoJefe = emp.nombre;
    this.formSolicitud.jefeInmediato = emp.nombre;
    this.mostrarDropdownJefe = false;
  }

  limpiarJefe() {
    this.jefeSeleccionado = null;
    this.filtroTextoJefe = '';
    this.formSolicitud.jefeInmediato = '';
    this.jefesFiltrados = [...this.empleados];
    this.mostrarDropdownJefe = false;
  }

  onBlurDropdownJefe() {
    setTimeout(() => {
      this.mostrarDropdownJefe = false;
    }, 250);
  }

  // --- CÁLCULO DE PERIODO DE 1 AÑO Y DÍAS A FAVOR ---

  calcularBalanceEmpleado() {
    if (!this.empleadoSeleccionado) {
      this.balanceEmpleado = null;
      this.cortesEmpleado = [];
      this.actualizarDatosMostrados();
      return;
    }

    const solicitudesEmpleado = this.datos.filter(d => d.idEmpleado == this.empleadoSeleccionado.id);
    this.cortesEmpleado = this.cortes.filter(c => c.idEmpleado == this.empleadoSeleccionado.id);
    const ultimoCorte = this.cortesEmpleado.length > 0
      ? this.cortesEmpleado[0]
      : (this.empleadoSeleccionado.ultimoCorte || null);

    this.balanceEmpleado = this.vacacionesService.calcularBalanceCompleto(
      this.empleadoSeleccionado.fechaIngreso,
      solicitudesEmpleado,
      ultimoCorte
    );

    this.actualizarDatosMostrados();
  }

  // --- MODAL RESET / CORTE DE SALDO (SOLO ACCESO RH) ---

  modalResetSaldo() {
    if (!this.empleadoSeleccionado || !this.puedeResetear) {
      return;
    }
    const ultimoCorte = this.cortesEmpleado.length > 0
      ? this.cortesEmpleado[0]
      : (this.empleadoSeleccionado.ultimoCorte || null);

    this.formReset = {
      fechaCorte: this.generales.hoy(),
      diasPendientes: this.balanceEmpleado ? this.balanceEmpleado.diasDisponibles : (ultimoCorte ? ultimoCorte.diasPendientes : 0),
      fechaIngreso: this.empleadoSeleccionado.fechaIngreso || '',
      observaciones: ''
    };
    this.actualizarPreviewReset();
    this.vistaModal = 'reset';
    this.generales.abrirModal();
  }

  actualizarPreviewReset() {
    if (!this.empleadoSeleccionado || !this.formReset.fechaCorte) {
      this.previewResetBalance = null;
      return;
    }
    const solicitudesEmpleado = this.datos.filter(d => d.idEmpleado == this.empleadoSeleccionado.id);
    const fechaIng = this.formReset.fechaIngreso || this.empleadoSeleccionado.fechaIngreso;
    this.previewResetBalance = this.vacacionesService.calcularBalanceCompleto(
      fechaIng,
      solicitudesEmpleado,
      {
        fechaCorte: this.formReset.fechaCorte,
        diasPendientes: Number(this.formReset.diasPendientes) || 0,
        observaciones: this.formReset.observaciones
      }
    );
  }

  guardarResetSaldo() {
    if (!this.empleadoSeleccionado || !this.puedeResetear) {
      return;
    }
    if (!this.formReset.fechaCorte) {
      this.generales.mensajeError('Debe seleccionar la fecha de corte del reset.');
      return;
    }
    const dias = Number(this.formReset.diasPendientes);
    if (isNaN(dias) || dias < 0) {
      this.generales.mensajeError('Los días pendientes deben ser un número mayor o igual a 0.');
      return;
    }

    const payload: any = {
      idEmpleado: this.empleadoSeleccionado.id,
      fechaCorte: this.formReset.fechaCorte,
      diasPendientes: Math.floor(dias),
      observaciones: this.formReset.observaciones || ''
    };
    if (this.formReset.fechaIngreso && this.formReset.fechaIngreso !== this.empleadoSeleccionado.fechaIngreso) {
      payload.fechaIngreso = this.formReset.fechaIngreso;
    }

    this.cargando = true;
    this.vacacionesService.reset(payload).subscribe(
      (resp: any) => {
        this.cargando = false;
        this.generales.mensajeCorrecto('Reset de saldo de vacaciones guardado correctamente.');
        if (resp && resp.corte) {
          this.cortes = [resp.corte, ...this.cortes];
          this.empleadoSeleccionado.ultimoCorte = resp.corte;
        }
        if (resp && resp.fechaIngreso) {
          this.empleadoSeleccionado.fechaIngreso = resp.fechaIngreso;
          const idx = this.empleados.findIndex(e => e.id == this.empleadoSeleccionado.id);
          if (idx >= 0) {
            this.empleados[idx].fechaIngreso = resp.fechaIngreso;
            this.empleados[idx].ultimoCorte = resp.corte || this.empleados[idx].ultimoCorte;
          }
        }
        this.calcularBalanceEmpleado();
        this.generales.cerrarModal();
      },
      error => {
        this.cargando = false;
        this.generales.interpretarError(error);
      }
    );
  }

  cambiarFiltroPeriodo(filtro: 'actual' | 'todos') {
    this.filtroPeriodo = filtro;
    this.actualizarDatosMostrados();
  }

  actualizarDatosMostrados() {
    if (!this.empleadoSeleccionado) {
      this.datosMostrados = [];
      return;
    }

    if (!this.balanceEmpleado) {
      this.datosMostrados = this.datos.filter(d => d.idEmpleado == this.empleadoSeleccionado.id);
      return;
    }

    if (this.filtroPeriodo === 'actual') {
      this.datosMostrados = this.balanceEmpleado.solicitudesActuales || [];
    } else {
      this.datosMostrados = this.datos.filter(d => d.idEmpleado == this.empleadoSeleccionado.id);
    }
  }

  // --- MODAL Y FORMULARIO DE NUEVA SOLICITUD ---

  modalNuevaSolicitud() {
    this.resetForm();

    if (this.empleadoSeleccionado) {
      this.formSolicitud.idEmpleado = this.empleadoSeleccionado.id;
      this.formSolicitud.empleadoObj = this.empleadoSeleccionado;
      this.onSeleccionarEmpleado(this.empleadoSeleccionado.id);
    }

    this.vistaModal = 'nueva';
    this.generales.abrirModal();
  }

  resetForm() {
    this.formSolicitud = {
      idEmpleado: '',
      empleadoObj: null,
      jefeInmediato: '',
      fechaInicio: '',
      fechaFin: '',
      diasDescanso: {
        lunes: false,
        martes: false,
        miercoles: false,
        jueves: false,
        viernes: false,
        sabado: true,
        domingo: true
      },
      observaciones: ''
    };
    this.antiguedadAnios = 0;
    this.diasTabulador = 0;
    this.diasNaturales = 0;
    this.diasEfectivos = 0;
    this.diasDescansoConteo = 0;
    this.textoPeriodo = '';
    this.calendariosPeriodo = [];
    this.filtroTextoJefe = '';
    this.jefeSeleccionado = null;
    this.mostrarDropdownJefe = false;
    this.jefesFiltrados = [...this.empleados];
    this.solicitudTraslapada = null;
  }

  onSeleccionarEmpleado(id: any) {
    this.formSolicitud.idEmpleado = id;
    const emp = this.empleados.find(e => e.id == id);
    this.formSolicitud.empleadoObj = emp;

    if (emp && emp.fechaIngreso) {
      const res = this.vacacionesService.calcularDiasCorresponden(emp.fechaIngreso);
      this.antiguedadAnios = res.aniosAntiguedad;
      this.diasTabulador = res.diasVacaciones;
    } else {
      this.antiguedadAnios = 0;
      this.diasTabulador = 0;
    }
    this.calcularPeriodo();
  }

  toggleDiaDescanso() {
    this.calcularPeriodo();
  }

  verificarTraslape(empId: any, inicio: string, fin: string): any {
    if (!empId || !inicio || !fin) return null;
    return this.datos.find(d => {
      if (d.idEmpleado != empId) return false;
      if (d.eliminado == 1) return false;
      // "a menos que la otra solicitud este eliminada o rechazada"
      if (d.estatus === 'Rechazado') return false;

      const dInicio = d.fechaInicio;
      const dFin = d.fechaFin;
      if (!dInicio || !dFin) return false;

      // Solapamiento: inicio <= dFin && fin >= dInicio
      return inicio <= dFin && fin >= dInicio;
    });
  }

  puedeAutorizar(item: any): boolean {
    // Si no hay jefe no aparezcan
    if (!item || !item.idJefeInmediato) {
      return false;
    }
    // Solo le aparezcan al jefe que este asignado en ese momento
    return !!this.idEmpleadoLogueado && String(item.idJefeInmediato) === String(this.idEmpleadoLogueado);
  }

  calcularPeriodo() {
    if (!this.formSolicitud.fechaInicio || !this.formSolicitud.fechaFin) {
      this.diasNaturales = 0;
      this.diasEfectivos = 0;
      this.diasDescansoConteo = 0;
      this.textoPeriodo = '';
      this.calendariosPeriodo = [];
      this.solicitudTraslapada = null;
      return;
    }

    const empId = this.empleadoSeleccionado ? this.empleadoSeleccionado.id : this.formSolicitud.idEmpleado;
    this.solicitudTraslapada = this.verificarTraslape(empId, this.formSolicitud.fechaInicio, this.formSolicitud.fechaFin);

    const start = new Date(this.formSolicitud.fechaInicio + 'T00:00:00');
    const end = new Date(this.formSolicitud.fechaFin + 'T00:00:00');

    if (start > end) {
      this.textoPeriodo = 'La fecha de inicio debe ser anterior o igual a la fecha de fin.';
      this.diasEfectivos = 0;
      this.calendariosPeriodo = [];
      return;
    }

    // Calcular días naturales y días efectivos
    let current = new Date(start);
    let efectivos = 0;
    let descansos = 0;
    let naturales = 0;

    const mapDiasDescanso: { [key: number]: boolean } = {
      0: this.formSolicitud.diasDescanso.domingo, // 0 = Domingo en Date.getDay()
      1: this.formSolicitud.diasDescanso.lunes,
      2: this.formSolicitud.diasDescanso.martes,
      3: this.formSolicitud.diasDescanso.miercoles,
      4: this.formSolicitud.diasDescanso.jueves,
      5: this.formSolicitud.diasDescanso.viernes,
      6: this.formSolicitud.diasDescanso.sabado
    };

    const diasVacacionesMap = new Set<string>();
    const diasDescansoMap = new Set<string>();

    while (current <= end) {
      naturales++;
      const dayOfWeek = current.getDay();
      const dateIso = this.formatDateIso(current);

      if (mapDiasDescanso[dayOfWeek]) {
        descansos++;
        diasDescansoMap.add(dateIso);
      } else {
        efectivos++;
        diasVacacionesMap.add(dateIso);
      }

      current.setDate(current.getDate() + 1);
    }

    this.diasNaturales = naturales;
    this.diasEfectivos = efectivos;
    this.diasDescansoConteo = descansos;

    this.textoPeriodo = `Del ${this.formatFechaLegible(start)} al ${this.formatFechaLegible(end)}`;
    this.generarDosCalendarios(start, end, diasVacacionesMap, diasDescansoMap);
  }

  formatFechaLegible(fecha: Date): string {
    const diasNombres = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    const meses = [
      'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
      'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'
    ];
    return `${diasNombres[fecha.getDay()]} ${fecha.getDate()} de ${meses[fecha.getMonth()]} de ${fecha.getFullYear()}`;
  }

  formatDateIso(fecha: Date): string {
    const yyyy = fecha.getFullYear();
    const mm = String(fecha.getMonth() + 1).padStart(2, '0');
    const dd = String(fecha.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
  }

  generarDosCalendarios(start: Date, end: Date, vacacionesSet: Set<string>, descansosSet: Set<string>) {
    const m1Year = start.getFullYear();
    const m1Month = start.getMonth();

    let m2Year = m1Year;
    let m2Month = m1Month + 1;
    if (m2Month > 11) {
      m2Month = 0;
      m2Year++;
    }

    if (end.getFullYear() > m1Year || end.getMonth() > m1Month) {
      m2Year = end.getFullYear();
      m2Month = end.getMonth();
    }

    const cal1 = this.construirMatrizMes(m1Year, m1Month, vacacionesSet, descansosSet);
    const cal2 = this.construirMatrizMes(m2Year, m2Month, vacacionesSet, descansosSet);

    this.calendariosPeriodo = [cal1, cal2];
  }

  construirMatrizMes(year: number, month: number, vacacionesSet: Set<string>, descansosSet: Set<string>): CalendarioMes {
    const primerDiaMes = new Date(year, month, 1);
    const ultimoDiaMes = new Date(year, month + 1, 0);

    let startDayOfWeek = primerDiaMes.getDay() - 1;
    if (startDayOfWeek === -1) startDayOfWeek = 6;

    const totalDias = ultimoDiaMes.getDate();
    const semanas: DiaMes[][] = [];
    let semanaActual: DiaMes[] = [];

    for (let i = 0; i < startDayOfWeek; i++) {
      semanaActual.push({ numero: null, fechaStr: null, esVacacion: false, esDescanso: false });
    }

    for (let dia = 1; dia <= totalDias; dia++) {
      const fecha = new Date(year, month, dia);
      const iso = this.formatDateIso(fecha);

      semanaActual.push({
        numero: dia,
        fechaStr: iso,
        esVacacion: vacacionesSet.has(iso),
        esDescanso: descansosSet.has(iso)
      });

      if (semanaActual.length === 7) {
        semanas.push(semanaActual);
        semanaActual = [];
      }
    }

    if (semanaActual.length > 0) {
      while (semanaActual.length < 7) {
        semanaActual.push({ numero: null, fechaStr: null, esVacacion: false, esDescanso: false });
      }
      semanas.push(semanaActual);
    }

    return {
      nombreMes: this.mesesNombres[month],
      anio: year,
      diasSemana: ['Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sá', 'Do'],
      semanas
    };
  }

  guardarSolicitud() {
    const empId = this.empleadoSeleccionado ? this.empleadoSeleccionado.id : this.formSolicitud.idEmpleado;

    if (!empId) {
      this.generales.mensajeError('Debe seleccionar un empleado.');
      return;
    }
    if (!this.formSolicitud.jefeInmediato) {
      this.generales.mensajeError('Debe ingresar el nombre del jefe inmediato.');
      return;
    }
    if (!this.formSolicitud.fechaInicio || !this.formSolicitud.fechaFin) {
      this.generales.mensajeError('Debe seleccionar la fecha de inicio y fecha de fin.');
      return;
    }
    if (this.diasEfectivos <= 0) {
      this.generales.mensajeError('El periodo seleccionado no contiene días de vacaciones válidos.');
      return;
    }

    // Validar traslape con otra solicitud activa (no eliminada y no rechazada)
    const traslape = this.verificarTraslape(empId, this.formSolicitud.fechaInicio, this.formSolicitud.fechaFin);
    if (traslape) {
      this.generales.mensajeError(
        `No se puede registrar: El periodo solicitado (${this.formSolicitud.fechaInicio} al ${this.formSolicitud.fechaFin}) se traslapa con otra solicitud del ${traslape.fechaInicio} al ${traslape.fechaFin} con estatus '${traslape.estatus}'. Para solicitar estas fechas, la otra solicitud debe estar eliminada o rechazada.`
      );
      return;
    }

    const descansosArr: string[] = [];
    if (this.formSolicitud.diasDescanso.sabado) descansosArr.push('Sábado');
    if (this.formSolicitud.diasDescanso.domingo) descansosArr.push('Domingo');
    if (this.formSolicitud.diasDescanso.lunes) descansosArr.push('Lunes');
    if (this.formSolicitud.diasDescanso.martes) descansosArr.push('Martes');
    if (this.formSolicitud.diasDescanso.miercoles) descansosArr.push('Miércoles');
    if (this.formSolicitud.diasDescanso.jueves) descansosArr.push('Jueves');
    if (this.formSolicitud.diasDescanso.viernes) descansosArr.push('Viernes');

    const payload = {
      idEmpleado: empId,
      idJefeInmediato: this.jefeSeleccionado ? this.jefeSeleccionado.id : null,
      jefeInmediato: this.formSolicitud.jefeInmediato,
      fechaInicio: this.formSolicitud.fechaInicio,
      fechaFin: this.formSolicitud.fechaFin,
      diasEfectivos: this.diasEfectivos,
      diasNaturales: this.diasNaturales,
      diasDescanso: descansosArr,
      observaciones: this.formSolicitud.observaciones,
      estatus: 'Pendiente'
    };

    this.cargando = true;
    this.vacacionesService.nuevo(payload).subscribe(
      (respuesta: any) => {
        this.cargando = false;
        this.generales.mensajeCorrecto('Solicitud de vacaciones registrada con éxito.');
        this.datos = [respuesta, ...this.datos];

        // Recalcular balance del empleado actual
        if (this.empleadoSeleccionado) {
          this.calcularBalanceEmpleado();
        }

        this.generales.cerrarModal();
        this.prepararImpresion(respuesta);
      },
      error => {
        this.cargando = false;
        this.generales.interpretarError(error);
      }
    );
  }

  prepararImpresion(solicitud: any) {
    const emp = this.empleados.find(e => e.id == solicitud.idEmpleado) || this.empleadoSeleccionado || {
      nombre: solicitud.empleado,
      puesto: solicitud.puesto,
      departamento: solicitud.departamento,
      sucursal: solicitud.sucursal,
      fechaIngreso: solicitud.fechaIngreso
    };

    let anios = 0;
    let diasTab = 0;
    if (emp && emp.fechaIngreso) {
      const res = this.vacacionesService.calcularDiasCorresponden(emp.fechaIngreso);
      anios = res.aniosAntiguedad;
      diasTab = res.diasVacaciones;
    }

    const start = new Date(solicitud.fechaInicio + 'T00:00:00');
    const end = new Date(solicitud.fechaFin + 'T00:00:00');

    const descansosSet = new Set<string>();
    const vacsSet = new Set<string>();

    const mapDiasDescansoBool: { [key: number]: boolean } = {
      0: solicitud.diasDescanso ? solicitud.diasDescanso.includes('Domingo') : true,
      1: solicitud.diasDescanso ? solicitud.diasDescanso.includes('Lunes') : false,
      2: solicitud.diasDescanso ? solicitud.diasDescanso.includes('Martes') : false,
      3: solicitud.diasDescanso ? solicitud.diasDescanso.includes('Miércoles') : false,
      4: solicitud.diasDescanso ? solicitud.diasDescanso.includes('Jueves') : false,
      5: solicitud.diasDescanso ? solicitud.diasDescanso.includes('Viernes') : false,
      6: solicitud.diasDescanso ? solicitud.diasDescanso.includes('Sábado') : true
    };

    let curr = new Date(start);
    while (curr <= end) {
      const iso = this.formatDateIso(curr);
      if (mapDiasDescansoBool[curr.getDay()]) {
        descansosSet.add(iso);
      } else {
        vacsSet.add(iso);
      }
      curr.setDate(curr.getDate() + 1);
    }

    const m1Year = start.getFullYear();
    const m1Month = start.getMonth();
    let m2Year = m1Year;
    let m2Month = m1Month + 1;
    if (m2Month > 11) {
      m2Month = 0;
      m2Year++;
    }
    if (end.getFullYear() > m1Year || end.getMonth() > m1Month) {
      m2Year = end.getFullYear();
      m2Month = end.getMonth();
    }

    const cal1 = this.construirMatrizMes(m1Year, m1Month, vacsSet, descansosSet);
    const cal2 = this.construirMatrizMes(m2Year, m2Month, vacsSet, descansosSet);

    this.solicitudImpresion = {
      ...solicitud,
      empleadoNombre: emp.nombre || solicitud.empleado,
      puesto: emp.puesto || solicitud.puesto || 'N/A',
      departamento: emp.departamento || solicitud.departamento || 'N/A',
      sucursal: emp.sucursal || solicitud.sucursal || 'N/A',
      fechaIngreso: emp.fechaIngreso || solicitud.fechaIngreso || 'N/A',
      antiguedadAnios: anios,
      diasTabulador: diasTab,
      textoPeriodo: `Del ${this.formatFechaLegible(start)} al ${this.formatFechaLegible(end)}`,
      calendarios: [cal1, cal2]
    };

    this.vistaModal = 'imprimir';
    this.generales.abrirModal();
  }

  imprimirVentana() {
    window.print();
  }

  autorizarSolicitud(item: any) {
    if (!item || !item.id) return;
    this.cargando = true;
    this.vacacionesService.cambiarEstatus({ id: item.id, estatus: 'Autorizado' }).subscribe(
      () => {
        this.cargando = false;
        item.estatus = 'Autorizado';
        this.generales.mensajeCorrecto('Solicitud autorizada exitosamente.');
        this.mostrar();
      },
      err => {
        this.cargando = false;
        this.generales.interpretarError(err);
      }
    );
  }

  rechazarSolicitud(item: any) {
    if (!item || !item.id) return;
    const motivo = prompt('Motivo de rechazo de la solicitud:') || '';
    this.cargando = true;
    this.vacacionesService.cambiarEstatus({ id: item.id, estatus: 'Rechazado', motivoRechazo: motivo }).subscribe(
      () => {
        this.cargando = false;
        item.estatus = 'Rechazado';
        item.motivoRechazo = motivo;
        this.generales.mensajeCorrecto('Solicitud rechazada.');
        this.mostrar();
      },
      err => {
        this.cargando = false;
        this.generales.interpretarError(err);
      }
    );
  }

  eliminar(item: any) {
    if (confirm('¿Está seguro de eliminar esta solicitud de vacaciones?')) {
      this.cargando = true;
      this.vacacionesService.eliminar(item).subscribe(
        (respuesta: any) => {
          this.cargando = false;
          this.generales.mensajeCorrecto('Solicitud eliminada.');
          this.datos = this.datos.filter(d => d.id !== item.id);
          this.seleccion = null;

          if (this.empleadoSeleccionado) {
            this.calcularBalanceEmpleado();
          }
        },
        error => {
          this.cargando = false;
          this.generales.interpretarError(error);
        }
      );
    }
  }
}
