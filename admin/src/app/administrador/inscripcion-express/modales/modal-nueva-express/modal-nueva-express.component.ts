import { Component, EventEmitter, Input, OnInit, Output } from '@angular/core';
import { GeneralesService } from '../../../../servicios/generales.service';

export interface PagoExpressForm {
  monto: string;
  idFormaPago: number;
  idMetodoPago: number;
  idBanco: number;
  idCuenta: number;
  referencia: string;
  nombreCuenta: string;
  fecha: string;
  imagen: string;
  observaciones: string;
}

@Component({
  selector: 'app-modal-nueva-express',
  templateUrl: './modal-nueva-express.component.html',
  styleUrl: './modal-nueva-express.component.css'
})
export class ModalNuevaExpressComponent implements OnInit {
  @Input() catalogos: any = {
    calendarios: [],
    niveles: [],
    sucursales: [],
    formas: [],
    metodos: [],
    bancos: [],
    cuentas: []
  };
  @Input() guardando = false;
  @Output() guardar = new EventEmitter<any>();
  @Output() cancelar = new EventEmitter<void>();

  nombre = '';
  celular = '';
  tipoContacto: 'alumno' | 'tutor' = 'alumno';
  idCalendario = 0;
  idNivel = 0;
  idSucursal = 0;
  observaciones = '';

  pagosAgregados: PagoExpressForm[] = [];
  pagoActual: PagoExpressForm = this.crearPagoVacio();

  constructor(public generales: GeneralesService) {}

  ngOnInit(): void {
    const calSesion = Number(localStorage.getItem('calendario') || 0);
    if (calSesion > 0 && this.catalogos?.calendarios?.some((c: any) => Number(c.id) === calSesion)) {
      this.idCalendario = calSesion;
    } else if (this.catalogos?.calendarios?.length > 0) {
      this.idCalendario = Number(this.catalogos.calendarios[0].id);
    }

    if (this.catalogos?.niveles?.length === 1) {
      this.idNivel = Number(this.catalogos.niveles[0].id);
    }

    const sucSesion = Number(localStorage.getItem('sucursal') || 0);
    if (
      sucSesion > 0 &&
      sucSesion !== 1 &&
      sucSesion !== 10 &&
      this.catalogos?.sucursales?.some((s: any) => Number(s.id) === sucSesion)
    ) {
      this.idSucursal = sucSesion;
    } else if (this.catalogos?.sucursales?.length === 1) {
      this.idSucursal = Number(this.catalogos.sucursales[0].id);
    }
  }

  crearPagoVacio(): PagoExpressForm {
    const hoy = new Date().toISOString().split('T')[0];
    return {
      monto: '',
      idFormaPago: 1,
      idMetodoPago: 2,
      idBanco: 0,
      idCuenta: 0,
      referencia: '',
      nombreCuenta: '',
      fecha: hoy,
      imagen: '',
      observaciones: ''
    };
  }

  get totalAcumulado(): number {
    let total = 0;
    this.pagosAgregados.forEach(p => {
      const m = parseFloat(String(p.monto).replace(/,/g, ''));
      if (!isNaN(m)) total += m;
    });
    const actual = parseFloat(String(this.pagoActual.monto || '').replace(/,/g, ''));
    if (!isNaN(actual) && actual > 0) {
      total += actual;
    }
    return Math.round(total * 100) / 100;
  }

  cambiarFormaPago(idFormaPago: any): void {
    this.pagoActual.idFormaPago = Number(idFormaPago || 0);
    if (this.pagoActual.idFormaPago === 1) {
      this.pagoActual.idBanco = 0;
      this.pagoActual.idCuenta = 0;
      this.pagoActual.referencia = '';
      this.pagoActual.nombreCuenta = '';
      this.pagoActual.imagen = '';
    }
  }

  validarPagoItem(pago: PagoExpressForm): boolean {
    const montoLimpio = String(pago.monto ?? '').replace(/,/g, '').trim();
    const monto = parseFloat(montoLimpio);
    if (isNaN(monto) || monto <= 0) {
      this.generales.mensajeError('Ingresa un monto de pago válido mayor a 0.');
      return false;
    }
    if (Number(pago.idFormaPago) <= 0) {
      this.generales.mensajeError('Selecciona una forma de pago.');
      return false;
    }
    if (Number(pago.idFormaPago) > 1) {
      if (Number(pago.idBanco) <= 0) {
        this.generales.mensajeError('Selecciona el banco del pago.');
        return false;
      }
      if (Number(pago.idCuenta) <= 0) {
        this.generales.mensajeError('Selecciona la cuenta bancaria destino.');
        return false;
      }
      if (!String(pago.referencia || '').trim()) {
        this.generales.mensajeError('Ingresa la clave de rastreo o número de referencia.');
        return false;
      }
      if (!String(pago.nombreCuenta || '').trim()) {
        this.generales.mensajeError('Ingresa el nombre del titular o concepto bancario.');
        return false;
      }
      if (!String(pago.fecha || '').trim()) {
        this.generales.mensajeError('Ingresa la fecha del pago.');
        return false;
      }
    }
    return true;
  }

  agregarPagoALista(): void {
    if (!this.validarPagoItem(this.pagoActual)) {
      return;
    }
    this.pagosAgregados.push({ ...this.pagoActual });
    this.pagoActual = this.crearPagoVacio();
  }

  quitarPago(index: number): void {
    this.pagosAgregados.splice(index, 1);
  }

  nombreCatalogo(lista: any[], id: number): string {
    if (!Array.isArray(lista)) return '';
    const encontrado = lista.find((x: any) => Number(x.id) === Number(id));
    return encontrado ? encontrado.nombre : '';
  }

  submit(): void {
    if (this.guardando) return;

    if (!this.nombre.trim()) {
      this.generales.mensajeError('Ingresa el nombre del alumno o padre/tutor.');
      return;
    }
    if (!this.celular.trim()) {
      this.generales.mensajeError('Ingresa el número de celular.');
      return;
    }
    if (Number(this.idCalendario) <= 0) {
      this.generales.mensajeError('Selecciona un calendario.');
      return;
    }
    if (Number(this.idNivel) <= 0) {
      this.generales.mensajeError('Selecciona un nivel.');
      return;
    }
    if (Number(this.idSucursal) <= 0 || Number(this.idSucursal) === 1 || Number(this.idSucursal) === 10) {
      this.generales.mensajeError('Selecciona una sucursal.');
      return;
    }

    const pagosFinales: PagoExpressForm[] = [...this.pagosAgregados];
    const tieneMontoActual = String(this.pagoActual.monto ?? '').trim() !== '';

    if (tieneMontoActual || pagosFinales.length === 0) {
      if (!this.validarPagoItem(this.pagoActual)) {
        return;
      }
      pagosFinales.push({ ...this.pagoActual });
    }

    this.guardar.emit({
      nombre: this.nombre.trim(),
      celular: this.celular.trim(),
      tipoContacto: this.tipoContacto,
      idCalendario: Number(this.idCalendario),
      idNivel: Number(this.idNivel),
      idSucursal: Number(this.idSucursal),
      observaciones: this.observaciones.trim(),
      pagos: pagosFinales.map(p => ({
        ...p,
        monto: parseFloat(String(p.monto).replace(/,/g, '')),
        idFormaPago: Number(p.idFormaPago),
        idMetodoPago: Number(p.idMetodoPago || 2),
        idBanco: Number(p.idBanco || 0),
        idCuenta: Number(p.idCuenta || 0)
      }))
    });
  }

  cerrar(): void {
    this.cancelar.emit();
  }
}
