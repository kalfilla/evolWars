import { Component, DestroyRef, ElementRef, SecurityContext, ViewEncapsulation, afterNextRender, effect, inject, input, output, signal, viewChild } from '@angular/core';
import { DomSanitizer } from '@angular/platform-browser';
import { MatButtonModule } from '@angular/material/button';
import { MatDialog } from '@angular/material/dialog';
import { MatTooltipModule } from '@angular/material/tooltip';
import type { Editor } from '@tiptap/core';
import { Confirmation } from '../dialog/confirmation/confirmation';
import { Icon, IconName } from '../icon/icon';

export type ContentFormat = 'markdown' | 'html';
type FormatAction = 'bold' | 'italic' | 'bulletList' | 'blockquote';

@Component({
  selector: 'ew-content-editor',
  imports: [Icon, MatButtonModule, MatTooltipModule],
  templateUrl: './content-editor.html',
  styleUrl: './content-editor.css',
  encapsulation: ViewEncapsulation.None,
})
export class ContentEditor {
  private readonly destroy = inject(DestroyRef);
  private readonly sanitizer = inject(DomSanitizer);
  private readonly dialogs = inject(MatDialog);
  readonly value = input('');
  readonly format = input<ContentFormat>('markdown');
  readonly valueChange = output<string>();
  readonly formatChange = output<{ format: ContentFormat; value: string }>();

  private readonly surface = viewChild.required<ElementRef<HTMLElement>>('surface');
  protected readonly mode = signal<'visual' | 'source'>('visual');
  protected readonly editor = signal<Editor | null>(null);
  protected readonly error = signal('');
  protected readonly activeMarks = signal<ReadonlySet<FormatAction>>(new Set());
  protected readonly tools: readonly { action: FormatAction; label: string; icon: IconName }[] = [
    { action: 'bold', label: 'Negrita', icon: 'bold' },
    { action: 'italic', label: 'Cursiva', icon: 'italic' },
    { action: 'bulletList', label: 'Lista', icon: 'list' },
    { action: 'blockquote', label: 'Cita', icon: 'quote' },
  ];
  private loadedValue = '';
  private loadedFormat: ContentFormat | null = null;

  constructor() {
    afterNextRender(() => void this.loadEditor());
    this.destroy.onDestroy(() => this.editor()?.destroy());
    effect(() => {
      const editor = this.editor();
      const value = this.value();
      const format = this.format();
      if (editor && this.mode() === 'visual') this.loadContent(editor, value, format);
    });
  }

  private async loadEditor() {
    try {
      const [{ Editor }, { default: StarterKit }, { Markdown }] = await Promise.all([
        import('@tiptap/core'), import('@tiptap/starter-kit'), import('@tiptap/markdown'),
      ]);
      if (this.destroy.destroyed) return;
      this.editor.set(new Editor({
        element: this.surface().nativeElement,
        extensions: [StarterKit.configure({ link: { openOnClick: false } }), Markdown],
        editorProps: { attributes: { class: 'ew-rich-editable', role: 'textbox', 'aria-label': 'Contenido del aviso', 'aria-multiline': 'true' } },
        onTransaction: ({ editor }) => this.activeMarks.set(new Set(this.tools.filter(tool => editor.isActive(tool.action)).map(tool => tool.action))),
        onUpdate: ({ editor }) => {
          const value = editor.isEmpty ? '' : this.serialize(editor, this.format());
          this.loadedValue = value;
          this.valueChange.emit(value);
        },
      }));
    } catch {
      if (this.destroy.destroyed) return;
      this.error.set('No se pudo cargar el editor visual. Puedes seguir editando el código fuente.');
      this.mode.set('source');
    }
  }

  protected toggleFormat(action: FormatAction) {
    const chain = this.editor()?.chain().focus();
    if (!chain) return;
    if (action === 'bold') chain.toggleBold().run();
    if (action === 'italic') chain.toggleItalic().run();
    if (action === 'bulletList') chain.toggleBulletList().run();
    if (action === 'blockquote') chain.toggleBlockquote().run();
  }

  protected updateSource(value: string) { this.valueChange.emit(value); }

  protected async convert(format: ContentFormat) {
    const editor = this.editor();
    const value = this.value();
    if (format === this.format() || !editor) return;
    if (value && !await Confirmation.ask(this.dialogs, {
      title: 'Cambiar formato',
      message: 'La conversión puede cambiar o eliminar elementos que el formato de destino no admite.',
      action: 'Convertir contenido',
    })) return;
    if (this.destroy.destroyed) return;
    this.loadContent(editor, value, this.format());
    this.formatChange.emit({ format, value: editor.isEmpty ? '' : this.serialize(editor, format) });
  }

  private loadContent(editor: Editor, value: string, format: ContentFormat) {
    if (this.loadedFormat === format && this.loadedValue === value) return;
    const content = format === 'html' ? this.sanitizer.sanitize(SecurityContext.HTML, value) ?? '' : value;
    editor.commands.setContent(content, { contentType: format, emitUpdate: false });
    this.loadedValue = value;
    this.loadedFormat = format;
  }

  private serialize(editor: Editor, format: ContentFormat) {
    return format === 'markdown' ? editor.getMarkdown() : editor.getHTML();
  }
}
