import { Feedback } from '../../shared/feedback/feedback';
import { PageHeading } from '../../shared/page-heading/page-heading';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatButtonModule } from '@angular/material/button';
import { Icon } from '../../shared/icon/icon';
import { Component, TemplateRef, inject, signal, viewChild } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { Appearance } from '../../core/appearance';
import { AppearanceAsset } from '../../core/api';
import { AllGrid } from '../../shared/all-grid/all-grid';

/** Global administrator maintenance for header backgrounds and login branding. */
@Component({
  imports: [Feedback, PageHeading, FormsModule, MatFormFieldModule, MatInputModule, MatSelectModule, Icon, MatButtonModule, MatTooltipModule, AllGrid],
  templateUrl: './appearance-admin.html',
  styleUrl: './appearance-admin.css',
})
/** Lets global administrators upload, activate, and review branding assets. */
export class AppearanceAdmin {
  private readonly appearance = inject(Appearance);
  readonly assets = signal<AppearanceAsset[]>([]);
  readonly error = signal('');
  readonly busy = signal(false);
  readonly loading = signal(true);
  readonly headers = ['Vista previa', 'Nombre', 'Tipo', 'Estado'];
  readonly identify = (asset: AppearanceAsset) => asset.id;
  readonly kindLabel = (kind: string) => kind === 'logo' ? 'Logo' : 'Fondo del header';
  readonly cellTemplate = viewChild.required<TemplateRef<any>>('gridCells');
  readonly actionTemplate = viewChild.required<TemplateRef<any>>('gridActions');
  name = '';
  kind: AppearanceAsset['kind'] = 'background';
  file: File | null = null;

  constructor() { this.load(); }
  load() {
    this.loading.set(true);
    this.appearance.assets().subscribe({
      next: items => { this.assets.set(items); this.loading.set(false); },
      error: () => { this.error.set('No se han podido cargar los recursos.'); this.loading.set(false); },
    });
  }
  choose(event: Event) { this.file = (event.target as HTMLInputElement).files?.[0] ?? null; }
  save() {
    if (!this.name.trim() || !this.file) return;
    this.busy.set(true); this.error.set('');
    this.appearance.upload(this.name.trim(), this.kind, this.file).subscribe({
      next: () => { this.name = ''; this.file = null; this.busy.set(false); this.load(); },
      error: () => { this.busy.set(false); this.error.set('No se ha podido guardar el recurso. Comprueba el nombre, el formato y el tamaño.'); },
    });
  }
  activate(asset: AppearanceAsset) {
    this.appearance.activate(asset.id).subscribe({ next: () => this.load(), error: () => this.error.set('No se ha podido activar el logo.') });
  }
}
