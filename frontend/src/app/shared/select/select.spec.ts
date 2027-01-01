import { TestBed } from '@angular/core/testing';
import { provideTaiga } from '@taiga-ui/core';

import { Select } from './select';

describe('Select', () => {
    beforeEach(async () => {
        await TestBed.configureTestingModule({
            imports: [Select],
            providers: [provideTaiga()],
        }).compileComponents();
    });

    it('renders the selected option and emits changes', async () => {
        const fixture = TestBed.createComponent(Select);
        const changes = vi.fn();

        fixture.componentRef.setInput('label', 'Раздел');
        fixture.componentRef.setInput('options', [
            { value: 'php', label: 'PHP' },
            { value: 'sql', label: 'SQL' },
        ]);
        fixture.componentRef.setInput('value', 'php');
        fixture.componentInstance.valueChange.subscribe(changes);
        fixture.detectChanges();
        await fixture.whenStable();

        expect(fixture.nativeElement.textContent).toContain('Раздел');
        expect((fixture.nativeElement.querySelector('input') as HTMLInputElement).value).toBe('PHP');

        const component = fixture.componentInstance as unknown as {
            select(option: { value: string; label: string } | null): void;
        };

        component.select({ value: 'sql', label: 'SQL' });

        expect(changes).toHaveBeenCalledWith('sql');
    });
});
