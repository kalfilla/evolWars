import { Injectable, Pipe, PipeTransform } from '@angular/core';
import { NativeDateAdapter } from '@angular/material/core';

const dateTime = /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/;

/** Parses an ISO date-time value and normalizes it to a UTC instant. */
export function parseInstant(value: string) {
  return dateTime.test(value) ? new Date(value) : new Date(NaN);
}

export function localInstant(date: Date, hour: number, minute: number) {
  const instant = new Date(date.getFullYear(), date.getMonth(), date.getDate(), hour, minute);
  if (!Number.isFinite(+instant) || instant.getHours() !== hour || instant.getMinutes() !== minute) {
    throw new Error('La hora indicada no existe en tu zona horaria.');
  }
  const offset = -instant.getTimezoneOffset();
  const pad = (value: number) => String(value).padStart(2, '0');
  return `${instant.getFullYear()}-${pad(instant.getMonth() + 1)}-${pad(instant.getDate())}` +
    `T${pad(hour)}:${pad(minute)}:00${offset < 0 ? '-' : '+'}` +
    `${pad(Math.floor(Math.abs(offset) / 60))}:${pad(Math.abs(offset) % 60)}`;
}

@Injectable()
export class MondayDateAdapter extends NativeDateAdapter {
  override getFirstDayOfWeek() { return 1; }

  override parse(value: unknown): Date | null {
    if (typeof value !== 'string') return super.parse(value);
    if (!value.trim()) return null;
    const parts = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec(value.trim());
    if (!parts) return new Date(NaN);
    const [, day, month, year] = parts.map(Number);
    if (month < 1 || month > 12 || day < 1 || day > 31 || year < 1) return new Date(NaN);
    const date = this.createDate(year, month - 1, 1);
    date.setDate(day);
    return date.getMonth() === month - 1 && date.getDate() === day ? date : new Date(NaN);
  }
}

@Pipe({ name: 'ewDate' })
export class DateLabel implements PipeTransform {
  private readonly day = new Intl.DateTimeFormat('es-ES', {
    weekday: 'short', day: 'numeric', month: 'short', year: 'numeric',
  });
  private readonly time = new Intl.DateTimeFormat('es-ES', { hour: '2-digit', minute: '2-digit' });

  transform(value?: string | null) {
    if (!value) return '—';
    const date = parseInstant(value);
    return Number.isFinite(+date) ? this.day.format(date) + ' · ' + this.time.format(date) : 'Fecha no válida';
  }
}

export const utcInstant = (date: Date) => date.toISOString().replace(/\.\d{3}Z$/, 'Z');
