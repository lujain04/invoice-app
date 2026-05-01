import { Routes } from '@angular/router';
import { ClientListComponent } from './components/client-list/client-list.component';
import { InvoiceListComponent } from './components/invoice-list/invoice-list.component';
import { InvoiceCreateComponent } from './components/invoice-create/invoice-create.component';
import { InvoiceImportComponent } from './components/invoice-import/invoice-import.component';
import { InvoiceDetailComponent } from './components/invoice-detail/invoice-detail.component';
import { ItemListComponent } from './components/item-list/item-list.component';

export const routes: Routes = [
  { path: '', redirectTo: 'clients', pathMatch: 'full' },
  { path: 'clients', component: ClientListComponent },
  { path: 'items', component: ItemListComponent },
  { path: 'invoices', component: InvoiceListComponent },
  { path: 'invoices/create', component: InvoiceCreateComponent },
  { path: 'invoices/import', component: InvoiceImportComponent },
  { path: 'invoices/:id', component: InvoiceDetailComponent },
];
