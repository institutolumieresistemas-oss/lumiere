import { Component, OnInit, Output, EventEmitter, Input } from '@angular/core';
import { GeneralesService } from '../../../../servicios/generales.service';

@Component({
  selector: 'app-modal-traspaso',
  templateUrl: './modal-traspaso.component.html',
  styleUrl: './modal-traspaso.component.css'
})
export class ModalTraspasoComponent {
  @Output() emitidor = new EventEmitter<any>();
  @Input() dato = {
    monto: '',
    idFormaPago: 0,
    idCuenta: 0,
    efectivo: false
  };
  @Input() cuenta: any;
  @Input() formas = [];
  @Input() cuentas: any[] = [];
  @Input() guardando = false;
  constructor(public generales: GeneralesService) { }
  
  ngOnInit(): void {
    this.dato = {
      monto: '',
      idFormaPago: (this.cuenta?.efectivo) ? 1 : 0,
      idCuenta: 0,
      efectivo: !!this.cuenta?.efectivo
    };
  }

  get cuentasDestino(): any[] {
    if (!Array.isArray(this.cuentas)) {
      return [];
    }
    if (this.cuenta?.efectivo) {
      return this.cuentas;
    }
    return this.cuentas.filter((c: any) => String(c.id) !== String(this.cuenta?.id));
  }

  get saldoDisponible(): number {
    const saldo = Number(this.cuenta?.totalFinal ?? 0);
    return isNaN(saldo) ? 0 : Math.round(saldo * 100) / 100;
  }

  get saldoFormateado(): string {
    return `${this.saldoDisponible < 0 ? '-' : ''}$${this.generales.milesNumeros(String(this.saldoDisponible))}`;
  }

  get montoNumerico(): number {
    const limpio = String(this.dato.monto ?? '').replace(/,/g, '').trim();
    const valor = parseFloat(limpio);
    return isNaN(valor) ? 0 : Math.round(valor * 100) / 100;
  }

  get fondosInsuficientes(): boolean {
    if (this.montoNumerico <= 0) {
      return false;
    }
    return Math.round(this.montoNumerico * 100) > Math.round(this.saldoDisponible * 100);
  }

  cambiarFormaPago(idFormaPago: any) {
    this.dato.idFormaPago = idFormaPago;
    if (Number(idFormaPago) === 1 && !this.cuenta?.efectivo) {
      this.dato.idCuenta = 0;
    }
  }
  
  emitir() {
    this.emitidor.emit({ ...this.dato });
  }
  
  cerrar() {
    this.generales.cerrarModal();
  }
}
