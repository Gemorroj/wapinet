import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { TuiRoot, provideTaiga } from '@taiga-ui/core';

import { ActionMenu, ActionMenuItem } from './action-menu';

@Component({
    imports: [ActionMenu, TuiRoot],
    template: `<tui-root><app-action-menu label="Действия с темой" [items]="items" (action)="changed($event)" /></tui-root>`,
})
class TestHost {
    readonly items: readonly ActionMenuItem[] = [
        { id: 'edit', label: 'Редактировать', link: ['/edit', 1] },
        { id: 'publish', label: 'Открыть доступ', disabled: true },
        { id: 'delete', label: 'Удалить', destructive: true },
    ];
    readonly changed = vi.fn();
}

describe('ActionMenu', () => {
    beforeEach(async () => {
        await TestBed.configureTestingModule({
            imports: [TestHost],
            providers: [provideRouter([]), provideTaiga()],
        }).compileComponents();
    });

    it('opens a dropdown with link, disabled and destructive items', async () => {
        const fixture = TestBed.createComponent(TestHost);

        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const trigger = fixture.nativeElement.querySelector('app-action-menu > button') as HTMLButtonElement;

        expect(trigger.getAttribute('aria-label')).toBe('Действия с темой');
        expect(trigger.querySelector('tui-icon')).not.toBeNull();

        trigger.click();
        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const edit = document.querySelector('a[tuiOption]') as HTMLAnchorElement | null;
        const publish = [...document.querySelectorAll('button[tuiOption]')].find((item) => item.textContent?.includes('Открыть доступ')) as
            HTMLButtonElement | undefined;
        const remove = [...document.querySelectorAll('button[tuiOption]')].find((item) => item.textContent?.includes('Удалить')) as
            HTMLButtonElement | undefined;

        expect(edit?.getAttribute('href')).toBe('/edit/1');
        expect(publish?.disabled).toBe(true);
        expect(remove?.classList.contains('app-action-menu__destructive')).toBe(true);

        remove?.click();
        fixture.detectChanges();
        await fixture.whenStable();

        expect(fixture.componentInstance.changed).toHaveBeenCalledWith('delete');
        expect(document.querySelector('tui-data-list')).toBeNull();

        fixture.destroy();
    });
});
