import { Component, inject, signal } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Api } from '../api';
import type { Changelog } from './changelog-dialog';

@Component({
  selector: 'ew-site-footer',
  templateUrl: './site-footer.html',
  styleUrl: './site-footer.css',
})
export class SiteFooter {
  private readonly api = inject(Api);
  private readonly dialog = inject(MatDialog);
  protected readonly changelog = signal<Changelog | null>(null);
  protected readonly error = signal('');
  protected readonly year = new Date().getFullYear();

  constructor() {
    this.api.get<Changelog>('changelog').subscribe({
      next: changelog => this.changelog.set(changelog),
      error: () => this.error.set('No se ha podido cargar el historial de versiones.'),
    });
  }

  protected openChangelog(event: MouseEvent) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || !this.changelog()) return;
    event.preventDefault();
    void import('./changelog-dialog').then(({ ChangelogDialog }) => {
      this.dialog.open(ChangelogDialog, { data: this.changelog(), width: '48rem' });
    }).catch(() => this.error.set('No se ha podido abrir el historial de versiones.'));
  }
}
