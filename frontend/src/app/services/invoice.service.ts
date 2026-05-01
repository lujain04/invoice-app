import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { Invoice, InvoiceItem } from '../models/invoice.model';
import { PagedResponse } from '../models/paged-response.model';

export interface CreateInvoicePayload {
  client_id: number;
  items: Omit<InvoiceItem, 'id' | 'subtotal'>[];
}

export interface ImportResult {
  imported: number;
  invoices: Invoice[];
  failed: number;
  failures: { row: number; reason: string }[];
}

@Injectable({ providedIn: 'root' })
export class InvoiceService {
  private readonly apiUrl = 'http://localhost:8000/invoices';

  constructor(private http: HttpClient) {}

  getAll(page = 1, pageSize = 10, clientId?: number): Observable<PagedResponse<Invoice>> {
    let params = new HttpParams()
      .set('page', page)
      .set('page_size', pageSize);
    if (clientId) params = params.set('client_id', clientId);
    return this.http.get<PagedResponse<Invoice>>(this.apiUrl, { params });
  }

  getById(id: number): Observable<Invoice> {
    return this.http.get<Invoice>(`${this.apiUrl}/${id}`);
  }

  create(payload: CreateInvoicePayload): Observable<Invoice> {
    return this.http.post<Invoice>(this.apiUrl, payload);
  }

  import(file: File): Observable<ImportResult> {
    const fd = new FormData();
    fd.append('file', file);
    return this.http.post<ImportResult>(`${this.apiUrl}/import`, fd);
  }
}
