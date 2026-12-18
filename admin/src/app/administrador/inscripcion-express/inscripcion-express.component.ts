import { Component, OnInit } from '@angular/core';
import { Router } from '@angular/router';
import swal from 'sweetalert2';
import { GeneralesService } from '../../servicios/generales.service';
import { InscripcionesExpressService } from '../../servicios/inscripciones-express.service';
import { InscripcionesService } from '../../servicios/inscripciones.service';
import { PdfService } from '../../servicios/pdf.service';

@Component({
  selector: 'app-inscripcion-express',
  templateUrl: './inscripcion-express.component.html',
  styleUrl: './inscripcion-express.component.css'
})
export class InscripcionExpressComponent implements OnInit {
  registros: any[] = [];
  catalogos: any = {
    calendarios: [],
    niveles: [],
    sucursales: [],
    formas: [],
    metodos: [],
    bancos: [],
    cuentas: []
  };

  filtroEstatus: 'pendiente' | 'completada' | 'todas' = 'pendiente';
  busqueda = '';
  cargando = false;
  guardando = false;
  vista = '';
  soloLecturaPagos = false;
  expressSeleccionada: any = null;

  // Catálogos para completar la inscripción oficial
  listas: any = {
    alumnos: { sexos: [] },
    inscripcion: {
      calendarios: [],
      niveles: [],
      subniveles: [],
      categorias: [],
      modalidades: [],
      cursos: [],
      sedes: [],
      turnos: [],
      horarios: [],
      sucursales: [],
      sedessucursales: []
    },
    cuenta: {
      metodos: [],
      formas: [],
      cuentas: [],
      bancos: [],
      abonos: [],
      cargos: [],
      descuentos: [],
      tipos: [],
      cursos: []
    },
    domicilio: { estados: [], municipios: [] },
    escolares: { tipos: [], escuelas: [], estados: [], municipios: [], universidades: [], centros: [], carreras: [] },
    publicitarios: { contacto: [], medios: [], vias: [], motivos: [], bachillerato: [], campanias: [], empresas: [] }
  };
  grupos: any = [];
  cupos: any = [];
  codigos: any = [];
  fichaInscripcion: any = this.getFichaVacia();

  constructor(
    public generales: GeneralesService,
    private expressService: InscripcionesExpressService,
    private inscripcionesService: InscripcionesService,
    private pdf: PdfService,
    private router: Router
  ) {}

  ngOnInit(): void {
    this.mostrar();
    this.cargarCatalogosInscripcion();
  }

  get pendientesCount(): number {
    return this.registros.filter(r => r.estatus === 'pendiente').length;
  }

  get completadasCount(): number {
    return this.registros.filter(r => r.estatus === 'completada').length;
  }

  get registrosFiltrados(): any[] {
    const term = this.busqueda.trim().toLowerCase();
    return this.registros.filter(item => {
      if (this.filtroEstatus !== 'todas' && item.estatus !== this.filtroEstatus) {
        return false;
      }
      if (!term) return true;
      const texto = [
        item.id,
        item.nombre,
        item.celular,
        item.calendario,
        item.nivel,
        item.sucursal,
        item.folioFicha,
        item.observaciones,
        ...(item.pagos || []).map((p: any) => p.folio)
      ]
        .filter(Boolean)
        .join(' ')
        .toLowerCase();
      return texto.includes(term);
    });
  }

  getFichaVacia() {
    return {
      alumno: {
        nombre: '',
        apellidoPaterno: '',
        apellidoMaterno: '',
        celular: '',
        telefono: '',
        correo: '',
        idSexo: 0,
        fechaNacimiento: ''
      },
      inscripcion: {
        idCalendario: 0,
        idNivel: 0,
        idSubnivel: 0,
        idCategoria: 0,
        idModalidad: 0,
        idCurso: 0,
        idSede: 0,
        idTurno: 0,
        idHorario: 0,
        idSucursalImparticion: 0,
        idSucursalInscripcion: 0,
        observaciones: '',
        idGrupo: 0,
        precio: ''
      },
      domicilio: {
        calle: '',
        numeroExterior: '',
        numeroInterior: '',
        colonia: '',
        codigoPostal: '',
        idEstado: 0,
        idMunicipio: 0
      },
      tutor: {
        nombre: '',
        celular: '',
        telefono: ''
      },
      escolares: {
        idTipoEscuela: 0,
        idEscuela: 0,
        idEstado: 0,
        idMunicipio: 0,
        promedio: '',
        intentos: '',
        idUniversidad: 0,
        idCentroUniversitario: 0,
        idCarrera: 0
      },
      publicitarios: {
        idMedioContacto: 0,
        idMedioPublicitario: 0,
        idViaPublicitaria: 0,
        idMotivoInscripcion: 0,
        idMotivoBachillerato: 0,
        idCampania: 0,
        curso: false,
        idEmpresa: 0
      },
      cuenta: {
        cargos: [],
        abonos: [],
        descuentos: []
      }
    };
  }

  mostrar(): void {
    this.cargando = true;
    this.expressService.mostrar({}).subscribe({
      next: (res: any) => {
        this.cargando = false;
        this.registros = Array.isArray(res?.registros) ? res.registros : [];
        if (res?.catalogos) {
          this.catalogos = res.catalogos;
        }
      },
      error: () => {
        this.cargando = false;
      }
    });
  }

  cargarCatalogosInscripcion(): void {
    this.inscripcionesService.mostrar({}).subscribe({
      next: (res: any) => {
        if (res?.listas) this.listas = res.listas;
        if (res?.grupos) this.grupos = res.grupos;
        if (res?.cupos) this.cupos = res.cupos;
        if (res?.codigos) this.codigos = res.codigos;
      },
      error: () => {}
    });
  }

  abrirModal(vista: string): void {
    this.vista = '';
    this.generales.delay(200).then(() => {
      this.vista = vista;
      this.generales.abrirModal();
    });
  }

  cerrarModal(): void {
    this.generales.cerrarModal();
    this.vista = '';
  }

  nuevaExpress(): void {
    this.expressSeleccionada = null;
    this.abrirModal('nueva');
  }

  guardarNuevaExpress(body: any): void {
    if (this.guardando) return;
    this.guardando = true;
    this.expressService.nuevo(body).subscribe({
      next: () => {
        this.guardando = false;
        this.cerrarModal();
        this.generales.mensajeCorrecto('Inscripción Express registrada e ingreso(s) cargados correctamente.');
        this.mostrar();
      },
      error: () => {
        this.guardando = false;
      }
    });
  }

  abrirPagos(item: any, soloLectura = false): void {
    this.expressSeleccionada = item;
    this.soloLecturaPagos = soloLectura;
    this.abrirModal('pago');
  }

  guardarPagoAdicional(body: any): void {
    if (this.guardando) return;
    this.guardando = true;
    this.expressService.agregarPago(body).subscribe({
      next: () => {
        this.guardando = false;
        this.cerrarModal();
        this.generales.mensajeCorrecto('Pago registrado e ingreso cargado correctamente.');
        this.mostrar();
      },
      error: () => {
        this.guardando = false;
      }
    });
  }

  iniciarCompletarInscripcion(item: any): void {
    this.expressSeleccionada = item;
    this.mapearExpressAFicha(item);
    this.abrirModal('inscribir');
  }

  mapearExpressAFicha(item: any): void {
    const ficha = this.getFichaVacia();
    const nombreLimpio = String(item?.nombre || '').trim();

    if (item?.tipoContacto === 'tutor') {
      ficha.tutor.nombre = nombreLimpio;
      ficha.tutor.celular = item.celular || '';
    } else {
      const partes = nombreLimpio.split(/\s+/).filter(Boolean);
      if (partes.length >= 3) {
        ficha.alumno.apellidoMaterno = partes.pop() || '';
        ficha.alumno.apellidoPaterno = partes.pop() || '';
        ficha.alumno.nombre = partes.join(' ');
      } else if (partes.length === 2) {
        ficha.alumno.nombre = partes[0];
        ficha.alumno.apellidoPaterno = partes[1];
      } else {
        ficha.alumno.nombre = nombreLimpio;
      }
      ficha.alumno.celular = item.celular || '';
    }

    ficha.inscripcion.idCalendario = Number(item.idCalendario || 0);
    ficha.inscripcion.idNivel = Number(item.idNivel || 0);
    const idSucursalExpress = Number(item.idSucursal || 0);
    const sucursalValida = idSucursalExpress > 0 && idSucursalExpress !== 1 && idSucursalExpress !== 10 ? idSucursalExpress : 0;
    ficha.inscripcion.idSucursalInscripcion = sucursalValida;
    ficha.inscripcion.idSucursalImparticion = sucursalValida;
    ficha.inscripcion.observaciones = `Inscripción Express #${item.id}${item.observaciones ? ' - ' + item.observaciones : ''}`;

    // Precargar pagos ya cobrados (marcados con esExpress: true para que se enlacen sin duplicar ingresos)
    const pagosPrevios = Array.isArray(item?.pagos) ? item.pagos : [];
    ficha.cuenta.abonos = pagosPrevios.map((p: any, idx: number) => ({
      id: idx + 1,
      idIngreso: Number(p.idIngreso),
      idPagoExpress: Number(p.id),
      folioIngreso: p.folio || '',
      esExpress: true,
      idConcepto: 1,
      concepto: 'Abono',
      monto: Number(p.monto).toFixed(2),
      total: Number(p.monto),
      idFormaPago: Number(p.idFormaPago),
      idMetodoPago: Number(p.idMetodoPago || 2),
      idBanco: Number(p.idBanco || 0),
      idCuenta: Number(p.idCuenta || 0),
      referencia: p.referencia || '',
      nombre: p.nombreCuenta || '',
      fecha: p.fecha || '',
      imagen: ''
    }));

    this.fichaInscripcion = ficha;
  }

  completarInscripcion(datosFicha: any): void {
    if (this.guardando || !this.expressSeleccionada?.id) return;

    const payload = {
      ...datosFicha,
      idInscripcionExpress: Number(this.expressSeleccionada.id)
    };

    this.guardando = true;
    this.inscripcionesService.nuevo(payload).subscribe({
      next: (respuesta: any) => {
        this.guardando = false;
        this.cerrarModal();
        this.generales.mensajeCorrecto('¡Inscripción completada y pagos enlazados correctamente!');
        this.mostrar();
        if (respuesta?.abonos && Array.isArray(respuesta.abonos)) {
          this.imprimir(respuesta.abonos);
        }
      },
      error: () => {
        this.guardando = false;
      }
    });
  }

  verFicha(idFicha: number): void {
    if (idFicha) {
      this.router.navigate(['/admin/ficha', idFicha]);
    }
  }

  eliminar(item: any): void {
    swal.fire({
      title: '¿Eliminar inscripción express?',
      text: `Se eliminará el registro #${item.id} de ${item.nombre}.`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#3085d6',
      confirmButtonText: 'Sí, eliminar',
      cancelButtonText: 'Cancelar'
    }).then(result => {
      if (result.isConfirmed) {
        this.expressService.eliminar({ id: item.id }).subscribe({
          next: () => {
            this.generales.mensajeCorrecto('Registro eliminado correctamente.');
            this.mostrar();
          }
        });
      }
    });
  }

  imprimir(abonos: any[]): void {
    abonos.forEach((abono: any) => {
      if (abono?.id) {
        this.pdf.pdfRecibo(abono.id);
      }
    });
  }
}
