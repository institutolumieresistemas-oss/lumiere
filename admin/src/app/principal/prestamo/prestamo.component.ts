import { Component, inject } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { PrestamosService } from '../../servicios/prestamos.service';
import { GeneralesService } from '../../servicios/generales.service';
import { PdfService } from '../../servicios/pdf.service';
import { datatableConfig } from '../../interfaces/tables.interface';

@Component({
  selector: 'app-prestamo',
  templateUrl: './prestamo.component.html',
  styleUrl: './prestamo.component.css'
})
export class PrestamoComponent {
  private rutaActivada = inject(ActivatedRoute);
  private servicio = inject(PrestamosService);
  private generales = inject(GeneralesService);
  private pdf = inject(PdfService);

  configuracion: datatableConfig = {
    alias: ['Fecha', 'Forma de pago', 'Cuenta', 'Monto', 'Registró', 'Ingreso'],
    encabezados: ['fecha', 'forma', 'cuenta', 'montoFormato', 'empleado', 'ingreso'],
    busqueda: true
  };
  id: any;
  datos: any;
  abonos: any[] = [];
  seleccion: any;
  vista = '';
  listas = {
    formaspagos: [],
    cuentas: [] 
  };
  abono = {
    idFormaPago: 0,
    idCuenta: 0,
    monto: ''
  };

  ngOnInit(){
    this.id = this.rutaActivada.snapshot.params['prestamo'];
    this.traer();
  }

  traer(){
    this.servicio.traer({id: this.id}).subscribe((respuesta: any) => {
      this.datos = respuesta.datos;
      const lista = Array.isArray(respuesta.datos?.lista_abonos) ? respuesta.datos.lista_abonos : [];
      this.abonos = lista.map((item: any) => ({
        ...item,
        fecha: item.fecha || (item.created_at ? String(item.created_at).slice(0, 16).replace('T', ' ') : ''),
        montoFormato: '$' + this.generales.milesNumeros(String(item.monto ?? 0))
      }));
      this.listas = respuesta.listas;
      this.seleccion = undefined;
    });
  }

  formatearMoneda(valor: any): string {
    return '$' + this.generales.milesNumeros(String(valor ?? 0));
  }

  alCambiarFormaPago(idFormaPago: any): void {
    this.abono.idFormaPago = idFormaPago;
    if (Number(idFormaPago) <= 1) {
      this.abono.idCuenta = 0;
    }
  }

  agregarAbono() {
    const dato = {
      tipoPrestador: this.datos.tipo,
      ...this.abono,
      id: this.datos.id
    };
    if (this.servicio.validarAbono(dato)) {
      this.servicio.abono(dato).subscribe((respuesta: any) => {
        this.generales.mensajeCorrecto('Abono agregado correctamente');
        if (respuesta && respuesta.id) {
          this.pdf.pdfAbonoPrestamo(respuesta.id);
        }
        this.traer();
        this.abono = {
          idFormaPago: 0,
          idCuenta: 0,
          monto: ''
        };
      },
      (error: any) => {
        this.generales.interpretarError(error);
      });
    }
  }

  imprimirComprobante(abonoSeleccionado?: any): void {
    const objetivo = abonoSeleccionado || this.seleccion;
    if (objetivo && objetivo.id) {
      this.pdf.pdfAbonoPrestamo(objetivo.id);
    }
  }
}
