import { Component, OnInit, OnDestroy } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { Subject } from 'rxjs';
import { takeUntil } from 'rxjs/operators';
import { InvoiceService } from '../../services/invoice.service';
import { ClientService } from '../../services/client.service';
import { Invoice } from '../../models/invoice.model';
import { PaginationComponent } from '../pagination/pagination.component';

@Component({
  selector: 'app-invoice-list',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink, PaginationComponent],
  templateUrl: './invoice-list.component.html',
})
export class InvoiceListComponent implements OnInit, OnDestroy {
  private destroy$ = new Subject<void>();
  invoices: Invoice[] = [];

  clientOptions: { id: number; label: string }[] = [];
  selectedClientId: number | null = null;

  page = 1;
  readonly pageSize = 10;
  total = 0;
  loading = false;

  constructor(
    private invoiceService: InvoiceService,
    private clientService: ClientService,
  ) {}

  ngOnInit(): void {
    this.clientService.getAllUnpaged()
      .pipe(takeUntil(this.destroy$))
      .subscribe(clients => {
        this.clientOptions = clients
          .map(c => ({ id: c.id, label: `${c.name} — ${c.company}` }))
          .sort((a, b) => a.label.localeCompare(b.label));
      });
    this.load();
  }

  ngOnDestroy(): void { this.destroy$.next(); this.destroy$.complete(); }

  load(): void {
    this.loading = true;
    this.invoiceService
      .getAll(this.page, this.pageSize, this.selectedClientId ?? undefined)
      .pipe(takeUntil(this.destroy$))
      .subscribe({
        next: res => {
          this.invoices = res.data;
          this.total    = res.total;
          this.loading  = false;
        },
        error: () => this.loading = false,
      });
  }

  applyFilter(): void {
    this.page = 1;
    this.load();
  }

  onPageChange(p: number): void {
    this.page = p;
    this.load();
  }
}
