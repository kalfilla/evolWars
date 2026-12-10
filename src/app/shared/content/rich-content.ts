import { Component, computed, input } from '@angular/core';
import { marked } from 'marked';

/** Renders rich notice content; Angular sanitizes the resulting innerHTML binding. */
@Component({
  selector: 'ew-rich-content',
  templateUrl: './rich-content.html',
  styleUrl: './rich-content.css',
})
/** Shared rich content component and behavior used across the SPA. */
export class RichContent {
  readonly content = input('');
  readonly format = input<'markdown' | 'html'>('markdown');
  readonly html = computed(() => this.format() === 'html' ? this.content() : marked.parse(this.content(), { async: false }));
}
