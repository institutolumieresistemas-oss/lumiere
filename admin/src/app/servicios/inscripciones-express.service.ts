import { Injectable } from '@angular/core';
import { HttpClient, HttpHeaders } from '@angular/common/http';
import { map } from 'rxjs';
import { GeneralesService } from './generales.service';
import { environment } from '../../environments/environment';

@Injectable({
  providedIn: 'root'
})
export class InscripcionesExpressService {
  uri = environment.url + 'inscripcionesExpress/';

  constructor(
    private http: HttpClient,
    private generales: GeneralesService
  ) {}

  private getHeaders(): HttpHeaders {
    return new HttpHeaders({
      'Content-Type': 'application/json',
      Authorization: 'bearer ' + this.generales.getSesionToken()
    });
  }

  mostrar(body: Record<string, unknown> = {}) {
    return this.http.post(this.uri + 'mostrar', body, { headers: this.getHeaders() }).pipe(map(r => r));
  }

  nuevo(body: Record<string, unknown>) {
    return this.http.post(this.uri + 'nuevo', body, { headers: this.getHeaders() }).pipe(map(r => r));
  }

  agregarPago(body: Record<string, unknown>) {
    return this.http.post(this.uri + 'agregarPago', body, { headers: this.getHeaders() }).pipe(map(r => r));
  }

  eliminar(body: Record<string, unknown>) {
    return this.http.post(this.uri + 'eliminar', body, { headers: this.getHeaders() }).pipe(map(r => r));
  }
}
