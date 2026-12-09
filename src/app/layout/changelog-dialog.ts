import { Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule } from '@angular/material/dialog';
import { marked } from 'marked';

export interface Changelog {
  version: string;
  markdown: string;
}

@Component({
  imports: [MatButtonModule, MatDialogModule],
  templateUrl: './changelog-dialog.html',
  styleUrl: './changelog-dialog.css',
})
export class ChangelogDialog {
  private readonly changelog = inject<Changelog>(MAT_DIALOG_DATA);
  protected readonly html = marked.parse(this.changelog.markdown, { async: false });
}
