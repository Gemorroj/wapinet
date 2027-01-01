import { FormatNumberPipe } from './format-number.pipe';

describe('FormatNumberPipe', () => {
    const pipe = new FormatNumberPipe();

    it('shortens large numbers with compact Latin suffixes', () => {
        expect(pipe.transform(3367229)).toBe('3,4M');
        expect(pipe.transform(24007)).toBe('24K');
        expect(pipe.transform(1200000000)).toBe('1,2B');
    });

    it('keeps small numbers unchanged', () => {
        expect(pipe.transform(0)).toBe('0');
        expect(pipe.transform(999)).toBe('999');
    });

    it('shows a dash for empty and invalid values', () => {
        expect(pipe.transform(null)).toBe('—');
        expect(pipe.transform(undefined)).toBe('—');
        expect(pipe.transform(Number.NaN)).toBe('—');
    });
});
