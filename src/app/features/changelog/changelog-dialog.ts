import { Dialog } from '../../shared/dialog/dialog';
import { Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { marked } from 'marked';

/** Renders release notes and opens the complete version history. */
export interface Changelog {
  version: string;
  markdown: string;
}

@Component({
  imports: [Dialog, MatButtonModule, MatDialogModule],
  templateUrl: './changelog-dialog.html',
  styleUrl: './changelog-dialog.css',
})
export class ChangelogDialog {
  private readonly ref = inject(MatDialogRef<ChangelogDialog>);
  protected readonly changelog = inject<Changelog>(MAT_DIALOG_DATA);
  protected readonly html = marked.parse(this.changelog.markdown.replace(/^## \[[^\]]+\]\s*\n/, ''), { async: false });
  close() { this.ref.close(); }
}
