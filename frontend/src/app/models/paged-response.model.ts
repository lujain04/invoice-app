export interface PagedResponse<T> {
  data: T[];
  total: number;
  page: number;
  page_size: number;
}
