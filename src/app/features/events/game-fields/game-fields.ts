import { Component, input, output } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';

export interface GameField {
  key: string;
  label: string;
  phase: 'event' | 'result';
  type: 'text' | 'number' | 'boolean' | 'choice';
  required: boolean;
  options: string[];
  order: number;
}

export type GameFieldValues = Record<string, string | number | boolean | null>;

export function missingGameFields(fields: readonly GameField[], values: GameFieldValues): boolean {
  return fields.some(field => field.required && (values[field.key] == null || values[field.key] === ''));
}

@Component({
  selector: 'ew-game-fields',
  imports: [FormsModule, MatFormFieldModule, MatInputModule, MatSelectModule],
  templateUrl: './game-fields.html',
  styleUrl: './game-fields.css',
})
export class GameFields {
  readonly fields = input.required<readonly GameField[]>();
  readonly values = input.required<GameFieldValues>();
  readonly valuesChange = output<GameFieldValues>();

  protected update(key: string, value: GameFieldValues[string]) {
    this.valuesChange.emit({ ...this.values(), [key]: value === '' ? null : value });
  }
}
