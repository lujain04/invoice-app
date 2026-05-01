import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { map } from 'rxjs/operators';
import { CatalogItem } from '../models/catalog-item.model';
import { PagedResponse } from '../models/paged-response.model';

@Injectable({ providedIn: 'root' })
export class ItemService {
  private readonly apiUrl = 'http://localhost:8000/items';

  constructor(private http: HttpClient) {}

  getAll(page = 1, pageSize = 10): Observable<PagedResponse<CatalogItem>> {
    const params = new HttpParams()
      .set('page', page)
      .set('page_size', pageSize);
    return this.http.get<PagedResponse<CatalogItem>>(this.apiUrl, { params });
  }

  getAllUnpaged(): Observable<CatalogItem[]> {
    const params = new HttpParams().set('page_size', 1000);
    return this.http.get<PagedResponse<CatalogItem>>(this.apiUrl, { params }).pipe(map(r => r.data));
  }

  create(data: Omit<CatalogItem, 'id'>): Observable<CatalogItem> {
    return this.http.post<CatalogItem>(this.apiUrl, data);
  }

  delete(id: number): Observable<void> {
    return this.http.delete<void>(`${this.apiUrl}/${id}`);
  }
}
