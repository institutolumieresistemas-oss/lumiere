import { Component } from '@angular/core';
import { datatableConfig } from '../../interfaces/tables.interface';
import { GeneralesService } from '../../servicios/generales.service';
import { TransferenciasService } from '../../servicios/transferencias.service';

@Component({
  selector: 'app-transferencias',
  templateUrl: './transferencias.component.html',
  styleUrl: './transferencias.component.css'
})
export class TransferenciasComponent {
  configuracion: datatableConfig = {
    alias: ['Calendario', 'Monto', 'Sucursal', 'Fecha', 'Emitido'],
    encabezados: ['calendario', 'formato', 'entrada', 'date', 'salida'],
    busqueda: true
  };
  datos: any[] = [];
  listas = {
    niveles: [],
    calendarios: [],
    sucursales: []
  }
  cargando = false;
  seleccion: any;
  vista: any;
  
  constructor(private generales: GeneralesService, private servicio: TransferenciasService){}
  
  ngOnInit(): void {
    this.mostrar();
  }

  private asignarColorEstatus(transferencia: any) {
    if (!transferencia) {
      return transferencia;
    }
    const aceptado = Number(transferencia.aceptado);
    const activo = transferencia.activo !== undefined && transferencia.activo !== null ? Number(transferencia.activo) : 1;
    const eliminado = transferencia.eliminado !== undefined && transferencia.eliminado !== null ? Number(transferencia.eliminado) : 0;

    let bg = 'bg-amarillo';
    if (aceptado === 2 || activo === 0 || eliminado === 1) {
      bg = 'bg-rojo';
    } else if (aceptado === 1) {
      bg = 'bg-verde';
    }

    return {
      ...transferencia,
      bg
    };
  }
  
  modal(vista: any){
    this.vista = '';
    this.generales.delay(500).then(fun => {
      this.vista = vista;
      this.generales.abrirModal();
    });
  }
  
  nuevo(dato: any){
    if(this.servicio.validar(dato)){
      this.cargando = true;
      this.servicio.nuevo(dato).subscribe((respuesta: any) => {
        this.cargando = false;
        this.generales.mensajeCorrecto('Transferencia agregada correctamente');
        const nuevaTransferencia = this.asignarColorEstatus(respuesta);
        this.datos = [nuevaTransferencia, ...(Array.isArray(this.datos) ? this.datos : [])];
        this.generales.cerrarModal();
      },
      error => {
        this.cargando = false;
        this.generales.interpretarError(error);
      });
    }
  }
  
  modificar(dato: any){
    if(this.servicio.validar(dato)){
      this.cargando = true;
      this.servicio.modificar(dato).subscribe((respuesta: any) => {
        this.cargando = false;
        this.generales.mensajeCorrecto('Transferencia modificada correctamente');
        this.datos = this.generales.actualizarDatoArray(this.datos, this.asignarColorEstatus(respuesta));
        this.generales.cerrarModal();
      },
      error => {
        this.cargando = false;
        this.generales.interpretarError(error);
      });
    }
  }
  
  
  mostrar(){
    this.cargando = true;
    this.servicio.creadas({}).subscribe((respuesta: any) => {
      this.cargando = false;
      const registros = Array.isArray(respuesta?.datos) ? respuesta.datos : [];
      this.datos = registros.map((item: any) => this.asignarColorEstatus(item));
      this.listas = respuesta?.listas ?? { niveles: [], calendarios: [], sucursales: [] };
    },
    error => {
      this.cargando = false;
      this.generales.interpretarError(error);
    });
  }
}
