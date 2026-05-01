import { Component, OnInit, OnDestroy } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Subject } from 'rxjs';
import { takeUntil } from 'rxjs/operators';
import { ItemService } from '../../services/item.service';
import { CatalogItem } from '../../models/catalog-item.model';
import { PaginationComponent } from '../pagination/pagination.component';

@Component({
  selector: 'app-item-list',
  standalone: true,
  imports: [CommonModule, FormsModule, PaginationComponent],
  templateUrl: './item-list.component.html',
})
export class ItemListComponent implements OnInit, OnDestroy {
  private destroy$ = new Subject<void>();
  items: CatalogItem[] = [];
  loading = false;

  page = 1;
  readonly pageSize = 10;
  total = 0;

  showForm = false;
  submitting = false;
  formError = '';
  successMsg = '';
  form = { name: '', unit_price: null as number | null };

  constructor(private itemService: ItemService) {}

  ngOnInit(): void { this.load(); }

  ngOnDestroy(): void { this.destroy$.next(); this.destroy$.complete(); }

  load(): void {
    this.loading = true;
    this.itemService.getAll(this.page, this.pageSize).pipe(takeUntil(this.destroy$)).subscribe({
      next: res => { this.items = res.data; this.total = res.total; this.loading = false; },
      error: () => this.loading = false,
    });
  }

  onPageChange(p: number): void { this.page = p; this.load(); }

  toggleForm(): void {
    this.showForm = !this.showForm;
    this.formError = '';
    this.successMsg = '';
    if (!this.showForm) this.form = { name: '', unit_price: null };
  }

  submit(): void {
    this.formError = '';
    if (!this.form.name) { this.formError = 'Name is required.'; return; }
    if (this.form.unit_price === null || this.form.unit_price <= 0) {
      this.formError = 'Unit price must be greater than 0.'; return;
    }
    this.submitting = true;
    this.itemService.create({ name: this.form.name, unit_price: this.form.unit_price }).pipe(takeUntil(this.destroy$)).subscribe({
      next: () => {
        this.successMsg = 'Item added.';
        this.form = { name: '', unit_price: null };
        this.showForm = false;
        this.page = 1;
        this.load();
        this.submitting = false;
      },
      error: () => { this.formError = 'Failed to add item.'; this.submitting = false; },
    });
  }

  delete(id: number): void {
    if (!confirm('Delete this item?')) return;
    this.itemService.delete(id).pipe(takeUntil(this.destroy$)).subscribe({
      next: () => {
        if (this.items.length === 1 && this.page > 1) this.page--;
        this.load();
      },
    });
  }
}
