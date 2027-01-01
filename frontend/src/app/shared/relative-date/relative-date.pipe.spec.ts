import { RelativeDatePipe } from './relative-date.pipe';

describe('RelativeDatePipe', () => {
    const pipe = new RelativeDatePipe();
    const now = new Date(2026, 10, 5, 18, 0);

    it('shows today with time', () => {
        expect(pipe.transform(new Date(2026, 10, 5, 16, 34), now)).toBe('Сегодня в 16:34');
    });

    it('shows yesterday and the day before yesterday', () => {
        expect(pipe.transform(new Date(2026, 10, 4, 9, 5), now)).toBe('Вчера в 09:05');
        expect(pipe.transform(new Date(2026, 10, 3, 23, 59), now)).toBe('Позавчера в 23:59');
    });

    it('shows tomorrow and the day after tomorrow', () => {
        expect(pipe.transform(new Date(2026, 10, 6, 8, 0), now)).toBe('Завтра в 08:00');
        expect(pipe.transform(new Date(2026, 10, 7, 8, 0), now)).toBe('Послезавтра в 08:00');
    });

    it('falls back to the absolute date with time', () => {
        expect(pipe.transform(new Date(2020, 0, 2, 3, 4), now)).toBe('02.01.2020 03:04');
    });

    it('handles empty and invalid values', () => {
        expect(pipe.transform(null, now)).toBe('');
        expect(pipe.transform('', now)).toBe('');
        expect(pipe.transform('not-a-date', now)).toBe('');
    });
});
