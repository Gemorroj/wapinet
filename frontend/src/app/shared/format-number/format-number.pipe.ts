import { Pipe, PipeTransform } from '@angular/core';

const FORMATTER = new Intl.NumberFormat('ru-RU', {
    notation: 'compact',
    maximumFractionDigits: 1,
});

@Pipe({ name: 'formatNumber' })
export class FormatNumberPipe implements PipeTransform {
    transform(value: number | null | undefined): string {
        if (null === value || undefined === value || Number.isNaN(value)) {
            return '—';
        }

        return FORMATTER.format(value)
            .replace(/[\u00a0\u202f]/gu, '')
            .replace('тыс.', 'K')
            .replace('млн', 'M')
            .replace('млрд', 'B')
            .replace('трлн', 'T');
    }
}
