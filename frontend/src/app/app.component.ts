import { Component } from '@angular/core';
import { RouterOutlet, RouterLink, RouterLinkActive } from '@angular/router';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [RouterOutlet, RouterLink, RouterLinkActive],
  template: `
    <nav>
      <span class="brand">Invoice Manager</span>
      <a routerLink="/clients" routerLinkActive="active">Clients</a>
      <a routerLink="/items" routerLinkActive="active">Items</a>
      <a routerLink="/invoices" routerLinkActive="active">Invoices</a>
      <a routerLink="/invoices/create" routerLinkActive="active">New Invoice</a>
      <a routerLink="/invoices/import" routerLinkActive="active">Import</a>
    </nav>
    <router-outlet />
  `
})
export class AppComponent {}
