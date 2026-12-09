import { importProvidersFrom } from '@angular/core';
import { OWL_DATE_TIME_LOCALE, OwlDateTimeIntl, OwlNativeDateTimeModule } from '@danielmoncada/angular-datetime-picker';

export const eventPickerProviders = [
  importProvidersFrom(OwlNativeDateTimeModule),
  { provide: OWL_DATE_TIME_LOCALE, useValue: 'es-ES' },
  { provide: OwlDateTimeIntl, useFactory: () => Object.assign(new OwlDateTimeIntl(), {
    cancelBtnLabel: 'Cancelar', setBtnLabel: 'Aplicar', rangeFromLabel: 'Desde', rangeToLabel: 'Hasta',
    upMinuteLabel: 'Subir minutos', downMinuteLabel: 'Bajar minutos',
    upHourLabel: 'Subir horas', downHourLabel: 'Bajar horas',
    prevMonthLabel: 'Mes anterior', nextMonthLabel: 'Mes siguiente',
    prevYearLabel: 'Año anterior', nextYearLabel: 'Año siguiente', switchToMonthViewLabel: 'Elegir fecha',
    switchToMultiYearViewLabel: 'Elegir año y mes',
  }) },
];
