import { Component, EventEmitter, Input, OnChanges, Output, SimpleChanges } from '@angular/core';
import { GeneralesService } from '../../../../servicios/generales.service';
import { PagoExpressForm } from '../modal-nueva-express/modal-nueva-express.component';

@Component({
  selector: 'app-modal-pago-express',
  templateUrl: './modal-pago-express.component.html',
  styleUrl: './modal-pago-express.component.css'
})
export class ModalPagoExpressComponent implements OnChanges {
  @Input() express: any = null;
  @Input() catalogos: any = {
    sucursales: [],
    formas: [],
    metodos: [],
    bancos: [],
    cuentas: []
  };
  @Input() soloLectura = false;
  @Input() guardando = false;
  @Output() guardarPago = new EventEmitter<any>();
  @Output() cancelar = new EventEmitter<void>();

  idSucursal = 0;
  pago: PagoExpressForm = this.crearPagoVacio();

  constructor(public generales: GeneralesService) {}

  ngOnChanges(changes: SimpleChanges): void {
    if (changes['express']) {
      const suc = Number(this.express?.idSucursal || 0);
      this.idSucursal = suc > 0 && suc !== 1 && suc !== 10 ? suc : 0;
    }
  }

  get requiereSeleccionarSucursal(): boolean {
    const suc = Number(this.express?.idSucursal || 0);
    return suc <= 0 || suc === 1 || suc === 10;
  }

  crearPagoVacio(): PagoExpressForm {
    return {
      monto: '',
      idFormaPago: 1,
      idMetodoPago: 2,
      idBanco: 0,
      idCuenta: 0,
      referencia: '',
      nombreCuenta: '',
      fecha: new Date().toISOString().split('T')[0],
      imagen: '',
      observaciones: ''
    };
  }

  cambiarFormaPago(idFormaPago: any): void {
    this.pago.idFormaPago = Number(idFormaPago || 0);
    if (this.pago.idFormaPago === 1) {
      this.pago.idBanco = 0;
      this.pago.idCuenta = 0;
      this.pago.referencia = '';
      this.pago.nombreCuenta = '';
      this.pago.imagen = '';
    }
  }

  submit(): void {
    if (this.guardando || this.soloLectura) return;

    const monto = parseFloat(String(this.pago.monto ?? '').replace(/,/g, '').trim());
    if (isNaN(monto) || monto <= 0) {
      this.generales.mensajeError('Ingresa un monto válido mayor a 0.');
      return;
    }
    if (Number(this.pago.idFormaPago) <= 0) {
      this.generales.mensajeError('Selecciona una forma de pago.');
      return;
    }
    if (Number(this.pago.idFormaPago) > 1) {
      if (Number(this.pago.idBanco) <= 0) {
        this.generales.mensajeError('Selecciona un banco.');
        return;
      }
      if (Number(this.pago.idCuenta) <= 0) {
        this.generales.mensajeError('Selecciona una cuenta bancaria.');
        return;
      }
      if (!String(this.pago.referencia || '').trim()) {
        this.generales.mensajeError('Ingresa la clave de rastreo o referencia.');
        return;
      }
      if (!String(this.pago.nombreCuenta || '').trim()) {
        this.generales.mensajeError('Ingresa el titular o concepto bancario.');
        return;
      }
      if (!String(this.pago.fecha || '').trim()) {
        this.generales.mensajeError('Ingresa la fecha del pago.');
        return;
      }
    }

    const sucursalFinal = this.requiereSeleccionarSucursal
      ? Number(this.idSucursal || 0)
      : Number(this.express?.idSucursal || 0);
    if (sucursalFinal <= 0 || sucursalFinal === 1 || sucursalFinal === 10) {
      this.generales.mensajeError('Selecciona una sucursal válida para registrar el pago.');
      return;
    }

    this.guardarPago.emit({
      idInscripcionExpress: Number(this.express.id),
      idSucursal: sucursalFinal,
      pago: {
        ...this.pago,
        monto,
        idFormaPago: Number(this.pago.idFormaPago),
        idMetodoPago: Number(this.pago.idMetodoPago || 2),
        idBanco: Number(this.pago.idBanco || 0),
        idCuenta: Number(this.pago.idCuenta || 0)
      }
    });
  }

  cerrar(): void {
    this.cancelar.emit();
  }
}
