import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { map } from 'rxjs/operators';
import { Client } from '../models/client.model';
import { PagedResponse } from '../models/paged-response.model';

@Injectable({ providedIn: 'root' })
export class ClientService {
  private readonly apiUrl = 'http://localhost:8000/clients';

  constructor(private http: HttpClient) {}

  getAll(page = 1, pageSize = 10, name?: string, company?: string): Observable<PagedResponse<Client>> {
    let params = new HttpParams()
      .set('page', page)
      .set('page_size', pageSize);
    if (name)    params = params.set('name', name);
    if (company) params = params.set('company', company);
    return this.http.get<PagedResponse<Client>>(this.apiUrl, { params });
  }

  getAllUnpaged(name?: string, company?: string): Observable<Client[]> {
    let params = new HttpParams().set('page_size', 1000);
    if (name)    params = params.set('name', name);
    if (company) params = params.set('company', company);
    return this.http.get<PagedResponse<Client>>(this.apiUrl, { params }).pipe(map(r => r.data));
  }

  create(data: Omit<Client, 'id'>): Observable<Client> {
    return this.http.post<Client>(this.apiUrl, data);
  }
}
