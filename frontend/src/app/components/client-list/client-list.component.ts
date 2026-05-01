import { Component, OnInit, OnDestroy } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Subject } from 'rxjs';
import { takeUntil } from 'rxjs/operators';
import { ClientService } from '../../services/client.service';
import { Client } from '../../models/client.model';
import { PaginationComponent } from '../pagination/pagination.component';

interface NewClientForm { name: string; email: string; company: string; address: string; }

@Component({
  selector: 'app-client-list',
  standalone: true,
  imports: [CommonModule, FormsModule, PaginationComponent],
  templateUrl: './client-list.component.html',
})
export class ClientListComponent implements OnInit, OnDestroy {
  private destroy$ = new Subject<void>();
  clients: Client[] = [];
  nameFilter = '';
  companyFilter = '';
  loading = false;

  page = 1;
  readonly pageSize = 10;
  total = 0;

  showForm = false;
  submitting = false;
  formError = '';
  successMsg = '';
  form: NewClientForm = { name: '', email: '', company: '', address: '' };

  constructor(private clientService: ClientService) {}

  ngOnInit(): void { this.load(); }

  ngOnDestroy(): void { this.destroy$.next(); this.destroy$.complete(); }

  load(): void {
    this.loading = true;
    this.clientService
      .getAll(this.page, this.pageSize, this.nameFilter || undefined, this.companyFilter || undefined)
      .pipe(takeUntil(this.destroy$))
      .subscribe({
        next: res => { this.clients = res.data; this.total = res.total; this.loading = false; },
        error: () => this.loading = false,
      });
  }

  onSearch(): void { this.page = 1; this.load(); }

  onPageChange(p: number): void { this.page = p; this.load(); }

  toggleForm(): void {
    this.showForm = !this.showForm;
    this.formError = '';
    this.successMsg = '';
    if (!this.showForm) this.resetForm();
  }

  submit(): void {
    this.formError = '';
    if (!this.form.name || !this.form.email || !this.form.company) {
      this.formError = 'Name, email and company are required.';
      return;
    }
    this.submitting = true;
    this.clientService.create(this.form).pipe(takeUntil(this.destroy$)).subscribe({
      next: () => {
        this.successMsg = 'Client added successfully.';
        this.resetForm();
        this.showForm = false;
        this.page = 1;
        this.load();
        this.submitting = false;
      },
      error: (err) => {
        this.formError = err?.error?.error ?? 'Failed to add client.';
        this.submitting = false;
      },
    });
  }

  private resetForm(): void {
    this.form = { name: '', email: '', company: '', address: '' };
  }
}
