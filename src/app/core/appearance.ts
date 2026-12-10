import { Injectable, inject } from '@angular/core';
import { Api, AppearanceAsset } from './api';

/** Shared API facade for branding assets used by the profile, header, and admin editor. */
@Injectable({ providedIn: 'root' })
/** Application-wide appearance state and infrastructure. */
export class Appearance {
  private readonly api = inject(Api);
  assets(kind?: AppearanceAsset['kind']) { return this.api.get<AppearanceAsset[]>('appearance/assets', kind ? { kind } : {}); }
  logo() { return this.api.get<{ url: string }>('appearance/logo'); }
  upload(name: string, kind: AppearanceAsset['kind'], file: File) {
    const form = new FormData();
    form.set('name', name);
    form.set('kind', kind);
    form.set('file', file);
    return this.api.send<AppearanceAsset>('POST', 'appearance/assets', form);
  }
  activate(id: number) { return this.api.send<AppearanceAsset>('PUT', `appearance/assets/${id}/activate`); }
}
