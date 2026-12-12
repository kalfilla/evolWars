import { Component, forwardRef, input, signal } from '@angular/core';
import { AbstractControl, ControlValueAccessor, NG_VALIDATORS, NG_VALUE_ACCESSOR, ValidationErrors, Validator } from '@angular/forms';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';

const pad = (part: number) => String(part).padStart(2, '0');

export function localDateValue(date: Date, withTime: boolean): string {
  const day = `${String(date.getFullYear()).padStart(4, '0')}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
  return withTime ? `${day}T${pad(date.getHours())}:${pad(date.getMinutes())}` : day;
}

@Component({
  selector: 'ew-date-field',
  imports: [MatFormFieldModule, MatInputModule],
  providers: [
    { provide: NG_VALUE_ACCESSOR, useExisting: forwardRef(() => DateField), multi: true },
    { provide: NG_VALIDATORS, useExisting: forwardRef(() => DateField), multi: true },
  ],
  templateUrl: './date-field.html',
  styleUrl: './date-field.css',
})
export class DateField implements ControlValueAccessor, Validator {
  readonly label = input.required<string>();
  readonly withTime = input(false);
  readonly requiredField = input(false);
  readonly autocomplete = input('off');
  protected readonly value = signal('');
  protected readonly disabled = signal(false);
  protected readonly error = signal('');
  private touched = false;
  private invalid = false;
  private changed: (value: string | null) => void = () => {};
  private blurred: () => void = () => {};
  private revalidate: () => void = () => {};

  writeValue(value: string | null): void { this.value.set(value ?? ''); }
  registerOnChange(fn: (value: string | null) => void): void { this.changed = fn; }
  registerOnTouched(fn: () => void): void { this.blurred = fn; }
  registerOnValidatorChange(fn: () => void): void { this.revalidate = fn; }
  setDisabledState(disabled: boolean): void { this.disabled.set(disabled); }
  validate(control: AbstractControl): ValidationErrors | null {
    return this.invalid || this.requiredField() && !control.value ? { dateField: true } : null;
  }

  protected update(field: HTMLInputElement): void {
    const value = field.value;
    const local = this.withTime() && value ? new Date(value) : null;
    const invalidTime = local !== null && (!Number.isFinite(+local) || localDateValue(local, true) !== value);
    this.invalid = field.validity.badInput || invalidTime;
    this.value.set(value);
    this.changed(this.invalid ? null : value || null);
    this.revalidate();
    if (this.touched) this.showError(field);
  }

  protected touch(field: HTMLInputElement): void {
    this.touched = true;
    this.blurred();
    this.showError(field);
  }

  private showError(field: HTMLInputElement): void {
    this.error.set(this.invalid ? 'Indica una fecha y hora válidas en tu zona horaria.'
      : this.requiredField() && !field.value ? 'La fecha es obligatoria.' : '');
  }
}
