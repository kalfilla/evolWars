import { Component, computed, input } from '@angular/core';
import { AllGrid } from '../all-grid/all-grid';
import { DatePipe, DecimalPipe } from '@angular/common';

/** One dated metric point used by the trend chart. */
export interface TrendPoint { date: string; value: number | null; infinite?: boolean }
export interface TrendSeries { label: string; points: TrendPoint[] }

@Component({
  selector: 'ew-trend-chart',
  imports: [DatePipe, DecimalPipe, AllGrid],
  templateUrl: './trend-chart.html',
  styleUrl: './trend-chart.css',
})
export class TrendChart {
  readonly label = input.required<string>();
  readonly series = input.required<TrendSeries[]>();

  protected readonly plot = computed(() => {
    const points = this.series().flatMap(series => series.points);
    if (!points.length) return null;
    const time = points.map(point => Date.parse(point.date));
    const values = points.flatMap(point => point.value === null ? [] : [point.value]);
    const start = Math.min(...time);
    const stop = Math.max(...time);
    const low = Math.min(0, ...values);
    const high = Math.max(1, ...values);
    const x = (date: string) => stop === start ? 330 : 52 + 564 * (Date.parse(date) - start) / (stop - start);
    const y = (value: number) => 158 - 128 * (value - low) / (high - low);
    return {
      start, stop, zero: y(0),
      ticks: [low, (low + high) / 2, high].map(value => ({ value, y: y(value) })),
      lines: this.series().map(series => {
        const markers = series.points.map(point => ({
          ...point, x: x(point.date), y: point.value === null ? 16 : y(point.value),
        }));
        const segments: string[] = [];
        let current: string[] = [];
        for (const point of markers) {
          if (point.value === null) {
            if (current.length) segments.push(current.join(' '));
            current = [];
          } else {
            current.push(point.x + ',' + point.y);
          }
        }
        if (current.length) segments.push(current.join(' '));
        return { label: series.label, segments, markers };
      }),
    };
  });
}
