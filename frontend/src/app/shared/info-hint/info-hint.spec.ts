import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { WA_IS_MOBILE } from '@ng-web-apis/platform';
import { TuiRoot, provideTaiga, tuiHintOptionsProvider } from '@taiga-ui/core';

import { InfoHint } from './info-hint';

@Component({
    imports: [InfoHint, TuiRoot],
    template: `
        <tui-root>
            <app-info-hint text="navigator.userAgent" label="Источник данных: User-Agent" />
            <ng-template #content>Подробности</ng-template>
            <app-info-hint [content]="content" label="Подробности" />
        </tui-root>
    `,
})
class TestHost {}

describe('InfoHint', () => {
    let isMobile = false;

    beforeEach(async () => {
        isMobile = false;

        await TestBed.configureTestingModule({
            imports: [InfoHint, TestHost],
            providers: [provideTaiga(), tuiHintOptionsProvider({ showDelay: 0, hideDelay: 0 }), { provide: WA_IS_MOBILE, useFactory: () => isMobile }],
        }).compileComponents();
    });

    it('renders an accessible hint button', () => {
        const fixture = TestBed.createComponent(InfoHint);

        fixture.componentRef.setInput('text', 'navigator.userAgent');
        fixture.componentRef.setInput('label', 'Источник данных: User-Agent');
        fixture.detectChanges();

        const button = fixture.nativeElement.querySelector('button') as HTMLButtonElement;

        expect(button.getAttribute('aria-label')).toBe('Источник данных: User-Agent');

        const describedBy = button.getAttribute('aria-describedby');
        expect(describedBy).toBeTruthy();
        expect(document.getElementById(describedBy ?? '')?.textContent).toBe('navigator.userAgent');
    });

    it('opens the hint on focus and closes it with Escape', async () => {
        const fixture = TestBed.createComponent(TestHost);

        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const button = fixture.nativeElement.querySelector('app-info-hint button') as HTMLButtonElement;

        button.focus();
        await vi.waitFor(() => {
            fixture.detectChanges();
            expect(document.querySelector('tui-hint')?.textContent).toContain('navigator.userAgent');
        });

        button.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
        await vi.waitFor(() => {
            fixture.detectChanges();
            expect(document.querySelector('tui-hint')).toBeNull();
        });

        fixture.destroy();
        button.blur();
    });

    it('toggles the hint on click', async () => {
        const fixture = TestBed.createComponent(TestHost);

        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const button = fixture.nativeElement.querySelector('app-info-hint button') as HTMLButtonElement;

        button.click();
        await vi.waitFor(() => {
            fixture.detectChanges();
            expect(document.querySelector('tui-hint')?.textContent).toContain('navigator.userAgent');
        });

        button.click();
        await vi.waitFor(() => {
            fixture.detectChanges();
            expect(document.querySelector('tui-hint')).toBeNull();
        });

        fixture.destroy();
    });

    it('shows template content on keyboard focus', async () => {
        const fixture = TestBed.createComponent(TestHost);

        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const buttons = fixture.nativeElement.querySelectorAll('app-info-hint button') as NodeListOf<HTMLButtonElement>;

        buttons[1].focus();
        await vi.waitFor(() => {
            fixture.detectChanges();
            expect(document.querySelector('tui-hint')?.textContent).toContain('Подробности');
        });

        fixture.destroy();
        buttons[1].blur();
    });

    it('shows the hint on tap on a mobile device', async () => {
        isMobile = true;

        const fixture = TestBed.createComponent(TestHost);

        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const trigger = fixture.nativeElement.querySelector('app-info-hint tui-icon') as HTMLElement;

        trigger.click();
        await vi.waitFor(() => {
            fixture.detectChanges();
            expect(document.querySelector('tui-hint')?.textContent).toContain('navigator.userAgent');
        });
        fixture.destroy();
    });

    it('renders template content', async () => {
        isMobile = true;

        const fixture = TestBed.createComponent(TestHost);

        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const triggers = fixture.nativeElement.querySelectorAll('app-info-hint .info-hint__trigger') as NodeListOf<HTMLElement>;

        triggers[1].click();
        await vi.waitFor(() => {
            fixture.detectChanges();
            expect(document.querySelector('tui-hint')?.textContent).toContain('Подробности');
        });
        fixture.destroy();
    });
});
