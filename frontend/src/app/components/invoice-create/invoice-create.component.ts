import { Component, OnInit, OnDestroy } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { Subject } from 'rxjs';
import { takeUntil } from 'rxjs/operators';
import { ClientService } from '../../services/client.service';
import { InvoiceService } from '../../services/invoice.service';
import { ItemService } from '../../services/item.service';
import { Client } from '../../models/client.model';
import { CatalogItem } from '../../models/catalog-item.model';

interface ItemRow {
  catalogItemId: number | null;
  description: string;
  quantity: number | null;
  unit_price: number | null;
}

@Component({
  selector: 'app-invoice-create',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  templateUrl: './invoice-create.component.html',
})
export class InvoiceCreateComponent implements OnInit, OnDestroy {
  private destroy$ = new Subject<void>();
  clients: Client[] = [];
  catalogItems: CatalogItem[] = [];
  selectedClientId: number | null = null;
  items: ItemRow[] = [{ catalogItemId: null, description: '', quantity: 1, unit_price: null }];
  submitting = false;
  error = '';
  qtyWarning = '';

  constructor(
    private clientService: ClientService,
    private invoiceService: InvoiceService,
    private itemService: ItemService,
    private router: Router
  ) {}

  ngOnInit(): void {
    this.clientService.getAllUnpaged().pipe(takeUntil(this.destroy$)).subscribe(c => this.clients = c);
    this.itemService.getAllUnpaged().pipe(takeUntil(this.destroy$)).subscribe(i => this.catalogItems = i);
  }

  ngOnDestroy(): void { this.destroy$.next(); this.destroy$.complete(); }

  onCatalogSelect(row: ItemRow): void {
    if (!row.catalogItemId) {
      row.description = '';
      row.unit_price = null;
      return;
    }
    const found = this.catalogItems.find(i => i.id === +row.catalogItemId!);
    if (found) {
      row.description = found.name;
      row.unit_price = found.unit_price;
    }
  }

  onQtyChange(row: ItemRow): void {
    if ((row.quantity ?? 0) < 1) {
      row.quantity = 1;
      this.qtyWarning = 'Quantity cannot be less than 1 — value has been reset to 1.';
    } else {
      this.qtyWarning = '';
    }
  }

  addItem(): void {
    this.items.push({ catalogItemId: null, description: '', quantity: 1, unit_price: null });
  }

  removeItem(i: number): void {
    if (this.items.length > 1) this.items.splice(i, 1);
  }

  get total(): number {
    return this.items.reduce((sum, it) => sum + ((it.quantity || 0) * (it.unit_price || 0)), 0);
  }

  submit(): void {
    this.error = '';
    if (!this.selectedClientId) { this.error = 'Please select a client.'; return; }
    const missingFields = this.items.some(it => !it.description || !it.quantity);
    if (missingFields) { this.error = 'All item fields are required.'; return; }
    const invalidPrice = this.items.some(it => it.unit_price === null || it.unit_price <= 0);
    if (invalidPrice) { this.error = 'Unit price must be greater than 0 for all items.'; return; }

    this.submitting = true;
    this.invoiceService.create({
      client_id: this.selectedClientId,
      items: this.items.map(it => ({
        description: it.description,
        quantity: it.quantity!,
        unit_price: it.unit_price!,
      }))
    }).pipe(takeUntil(this.destroy$)).subscribe({
      next: inv => this.router.navigate(['/invoices', inv.id]),
      error: () => { this.error = 'Failed to create invoice.'; this.submitting = false; }
    });
  }
}
