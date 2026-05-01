import { Component, OnDestroy } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import { Subject } from 'rxjs';
import { takeUntil } from 'rxjs/operators';
import { InvoiceService, ImportResult } from '../../services/invoice.service';

@Component({
  selector: 'app-invoice-import',
  standalone: true,
  imports: [CommonModule, RouterLink],
  templateUrl: './invoice-import.component.html',
})
export class InvoiceImportComponent implements OnDestroy {
  private destroy$ = new Subject<void>();
  selectedFile: File | null = null;
  dragover = false;
  uploading = false;
  result: ImportResult | null = null;
  error = '';

  constructor(private invoiceService: InvoiceService) {}

  onDragOver(e: DragEvent): void { e.preventDefault(); this.dragover = true; }
  onDragLeave(): void { this.dragover = false; }

  onDrop(e: DragEvent): void {
    e.preventDefault();
    this.dragover = false;
    const file = e.dataTransfer?.files?.[0];
    if (file) this.selectFile(file);
  }

  onFileChange(e: Event): void {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) this.selectFile(file);
  }

  selectFile(file: File): void {
    this.selectedFile = file;
    this.result = null;
    this.error = '';
  }

  upload(): void {
    if (!this.selectedFile) return;
    this.uploading = true;
    this.error = '';
    this.invoiceService.import(this.selectedFile).pipe(takeUntil(this.destroy$)).subscribe({
      next: r => { this.result = r; this.uploading = false; },
      error: () => { this.error = 'Import failed. Check file format.'; this.uploading = false; }
    });
  }

  ngOnDestroy(): void { this.destroy$.next(); this.destroy$.complete(); }
}
