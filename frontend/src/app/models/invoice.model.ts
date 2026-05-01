import { Client } from './client.model';

export interface InvoiceItem {
  id?: number;
  description: string;
  quantity: number;
  unit_price: number;
  subtotal?: number;
}

export interface Invoice {
  id: number;
  client: Client;
  created_at: string;
  total: number;
  items: InvoiceItem[];
}
