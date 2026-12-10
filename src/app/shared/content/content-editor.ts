import { Component, input, output } from '@angular/core';
import { ActionButton } from '../action-button/action-button';

/** Small accessible editor for plain Markdown and visual HTML notice content. */
@Component({
  selector: 'ew-content-editor',
  imports: [ActionButton],
  templateUrl: './content-editor.html',
  styleUrl: './content-editor.css',
})
/** Shared content editor component and behavior used across the SPA. */
export class ContentEditor {
  readonly value = input('');
  readonly format = input<'markdown' | 'html'>('markdown');
  readonly valueChange = output<string>();

  protected update(event: Event) {
    this.valueChange.emit((event.target as HTMLTextAreaElement).value);
  }

  protected updateHtml(event: Event) {
    this.valueChange.emit((event.target as HTMLDivElement).innerHTML);
  }

  protected formatSelection(command: 'bold' | 'italic' | 'insertUnorderedList' | 'formatBlock') {
    document.execCommand(command, false, command === 'formatBlock' ? 'blockquote' : undefined);
  }
}
