import { createFilterField, createFilterGroup } from './filter-state';

describe('filter state helpers', () => {
    it('keeps draft separate until committed', () => {
        const field = createFilterField('initial');

        field.draft.set('edited');
        expect(field.value()).toBe('initial');

        field.commit();
        expect(field.value()).toBe('edited');

        field.value.set('applied');
        field.sync();
        expect(field.draft()).toBe('applied');
    });

    it('sets both values and resets to the initial value', () => {
        const field = createFilterField<number | null>(null);

        field.set(10);
        expect(field.value()).toBe(10);
        expect(field.draft()).toBe(10);

        field.draft.set(20);
        field.reset();
        expect(field.value()).toBeNull();
        expect(field.draft()).toBeNull();
    });

    it('applies operations to the whole group', () => {
        const first = createFilterField('first');
        const second = createFilterField('second');
        const group = createFilterGroup([first, second]);

        first.draft.set('edited first');
        second.draft.set('edited second');
        group.commit();
        expect(first.value()).toBe('edited first');
        expect(second.value()).toBe('edited second');

        first.value.set('applied first');
        group.sync();
        expect(first.draft()).toBe('applied first');

        group.reset();
        expect(first.value()).toBe('first');
        expect(second.value()).toBe('second');
    });
});
