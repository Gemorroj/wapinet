import { Component, signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { TuiRoot, provideTaiga } from '@taiga-ui/core';

import { ConfirmDialog } from './confirm-dialog';

@Component({
    imports: [ConfirmDialog, TuiRoot],
    template: `
        <tui-root>
            <app-confirm-dialog
                [open]="open()"
                label="Удалить тему?"
                message="Тема будет удалена."
                [busy]="busy()"
                (openChange)="open.set($event)"
                (confirmed)="confirmed()"
            />
        </tui-root>
    `,
})
class TestHost {
    readonly open = signal(false);
    readonly busy = signal(false);
    readonly confirmed = vi.fn();
}

describe('ConfirmDialog', () => {
    beforeEach(async () => {
        await TestBed.configureTestingModule({
            imports: [TestHost],
            providers: [provideTaiga()],
        }).compileComponents();
    });

    it('confirms and cancels the action', async () => {
        const fixture = TestBed.createComponent(TestHost);

        fixture.detectChanges();
        fixture.componentInstance.open.set(true);
        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();
        await vi.waitFor(() => {
            expect(document.querySelector('tui-dialog')).not.toBeNull();
        });

        const dialog = document.querySelector('tui-dialog') as HTMLElement;

        expect(dialog.textContent).toContain('Удалить тему?');
        expect(dialog.textContent).toContain('Тема будет удалена.');

        const buttons = [...dialog.querySelectorAll('button')] as HTMLButtonElement[];
        const cancel = buttons.find((button) => 'Отмена' === button.textContent?.trim()) as HTMLButtonElement;

        cancel.click();
        fixture.detectChanges();
        await fixture.whenStable();

        expect(fixture.componentInstance.open()).toBe(false);
        expect(fixture.componentInstance.confirmed).not.toHaveBeenCalled();

        fixture.componentInstance.open.set(true);
        fixture.detectChanges();
        await fixture.whenStable();
        await vi.waitFor(() => {
            expect(document.querySelector('tui-dialog')).not.toBeNull();
        });

        const openedButtons = [...document.querySelectorAll('tui-dialog button')] as HTMLButtonElement[];
        const openedConfirm = openedButtons.find((button) => 'Удалить' === button.textContent?.trim()) as HTMLButtonElement;

        openedConfirm.click();
        fixture.detectChanges();

        expect(fixture.componentInstance.confirmed).toHaveBeenCalledTimes(1);

        fixture.destroy();
    });
});
