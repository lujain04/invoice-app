import { Component, Input, Output, EventEmitter, OnChanges } from '@angular/core';
import { CommonModule } from '@angular/common';

@Component({
  selector: 'app-pagination',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="pagination" *ngIf="totalPages > 1">
      <span class="pagination-info">{{ rangeStart }}–{{ rangeEnd }} of {{ total }}</span>
      <button class="btn btn-secondary btn-sm" (click)="go(page - 1)" [disabled]="page === 1">‹ Prev</button>
      <ng-container *ngFor="let p of pages">
        <span *ngIf="p === -1" class="pagination-ellipsis">…</span>
        <button *ngIf="p !== -1"
          class="btn btn-sm"
          [class.btn-primary]="p === page"
          [class.btn-secondary]="p !== page"
          (click)="go(p)">{{ p }}</button>
      </ng-container>
      <button class="btn btn-secondary btn-sm" (click)="go(page + 1)" [disabled]="page === totalPages">Next ›</button>
    </div>
    <div class="pagination-info" *ngIf="totalPages <= 1 && total > 0">
      Showing {{ total }} item{{ total !== 1 ? 's' : '' }}
    </div>
  `,
})
export class PaginationComponent implements OnChanges {
  @Input() total = 0;
  @Input() page = 1;
  @Input() pageSize = 10;
  @Output() pageChange = new EventEmitter<number>();

  totalPages = 0;
  pages: number[] = [];
  rangeStart = 0;
  rangeEnd = 0;

  ngOnChanges(): void {
    this.totalPages = Math.ceil(this.total / this.pageSize);
    this.rangeStart = this.total > 0 ? (this.page - 1) * this.pageSize + 1 : 0;
    this.rangeEnd = Math.min(this.page * this.pageSize, this.total);
    this.pages = this.buildPages();
  }

  go(p: number): void {
    if (p < 1 || p > this.totalPages) return;
    this.pageChange.emit(p);
  }

  private buildPages(): number[] {
    const total = this.totalPages;
    const cur = this.page;
    if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);

    const pages: number[] = [1];
    if (cur > 3) pages.push(-1);
    for (let p = Math.max(2, cur - 1); p <= Math.min(total - 1, cur + 1); p++) pages.push(p);
    if (cur < total - 2) pages.push(-1);
    pages.push(total);
    return pages;
  }
}
