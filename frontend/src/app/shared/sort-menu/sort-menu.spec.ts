import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { TuiRoot, provideTaiga } from '@taiga-ui/core';

import { SortMenu } from './sort-menu';

@Component({
    imports: [SortMenu, TuiRoot],
    template: `<tui-root><app-sort-menu [options]="options" [value]="value" (valueChange)="changed($event)" /></tui-root>`,
})
class TestHost {
    readonly options = [
        { value: 'newest', label: 'Сначала новые' },
        { value: 'views', label: 'По просмотрам' },
    ];
    value = 'views';
    readonly changed = vi.fn();
}

describe('SortMenu', () => {
    beforeEach(async () => {
        await TestBed.configureTestingModule({
            imports: [TestHost],
            providers: [provideTaiga()],
        }).compileComponents();
    });

    it('shows the selected option and emits a new value on click', async () => {
        const fixture = TestBed.createComponent(TestHost);

        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const trigger = fixture.nativeElement.querySelector('app-sort-menu > button') as HTMLButtonElement;

        expect(trigger.getAttribute('aria-label')).toBe('Сортировка: По просмотрам');
        expect(trigger.textContent).toContain('По просмотрам');

        trigger.click();
        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const options = [...document.querySelectorAll('button[tuiOption]')] as HTMLButtonElement[];
        const selected = options.find((option) => option.textContent?.includes('По просмотрам')) as HTMLButtonElement | undefined;
        const other = options.find((option) => option.textContent?.includes('Сначала новые')) as HTMLButtonElement | undefined;

        expect(options).toHaveLength(2);
        expect(selected?.querySelector('tui-icon')).not.toBeNull();
        expect(other?.querySelector('tui-icon')).toBeNull();

        other?.click();
        fixture.detectChanges();
        await fixture.whenStable();

        expect(fixture.componentInstance.changed).toHaveBeenCalledWith('newest');

        fixture.destroy();
    });
});
