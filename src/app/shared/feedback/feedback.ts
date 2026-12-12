import { Component, computed, input } from '@angular/core';
import { Icon, IconName } from '../icon/icon';

type FeedbackTone = 'info' | 'warning' | 'error' | 'success';

const feedbackIcons: Record<FeedbackTone, IconName> = {
  info: 'notices',
  warning: 'alertImportant',
  error: 'alertCritical',
  success: 'check',
};

@Component({
  selector: 'ew-feedback',
  imports: [Icon],
  templateUrl: './feedback.html',
  styleUrl: './feedback.css',
})
export class Feedback {
  readonly tone = input<FeedbackTone>('info');
  protected readonly glyph = computed(() => feedbackIcons[this.tone()]);
}
