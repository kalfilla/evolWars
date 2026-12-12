import { Component, inject, signal } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Api } from '../core/api';
import type { Changelog } from '../features/changelog/changelog-dialog';

@Component({
  selector: 'ew-site-footer',
  templateUrl: './site-footer.html',
  styleUrl: './site-footer.css',
})
/** Loads release metadata and opens the changelog from the shared footer. */
export class SiteFooter {
  private readonly api = inject(Api);
  private readonly dialog = inject(MatDialog);
  protected readonly changelog = signal<Changelog | null>(null);
  protected readonly error = signal('');
  protected readonly year = new Date().getFullYear();

  protected openChangelog(event: MouseEvent) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    const open = (changelog: Changelog) => import('../features/changelog/changelog-dialog').then(({ ChangelogDialog }) => {
      this.changelog.set(changelog);
      this.dialog.open(ChangelogDialog, { data: changelog, width: 'var(--dialog-form-width)' });
    });
    const cached = this.changelog();
    if (cached) {
      void open(cached).catch(() => this.error.set('No se ha podido abrir el historial de versiones.'));
      return;
    }
    this.api.get<Changelog>('changelog').subscribe({
      next: value => { void open(value).catch(() => this.error.set('No se ha podido abrir el historial de versiones.')); },
      error: () => this.error.set('No se ha podido cargar el historial de versiones.'),
    });
  }
}
