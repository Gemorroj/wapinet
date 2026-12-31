import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { WA_IS_MOBILE } from '@ng-web-apis/platform';
import { TuiRoot, provideTaiga } from '@taiga-ui/core';

import { InfoHint } from './info-hint';

@Component({
    imports: [InfoHint, TuiRoot],
    template: `<tui-root><app-info-hint text="navigator.userAgent" label="Источник данных: User-Agent" /></tui-root>`,
})
class TestHost {}

describe('InfoHint', () => {
    let isMobile = false;

    beforeEach(async () => {
        isMobile = false;

        await TestBed.configureTestingModule({
            imports: [InfoHint, TestHost],
            providers: [provideTaiga(), { provide: WA_IS_MOBILE, useFactory: () => isMobile }],
        }).compileComponents();
    });

    it('renders an accessible hint button', () => {
        const fixture = TestBed.createComponent(InfoHint);

        fixture.componentRef.setInput('text', 'navigator.userAgent');
        fixture.componentRef.setInput('label', 'Источник данных: User-Agent');
        fixture.detectChanges();

        const button = fixture.nativeElement.querySelector('button') as HTMLButtonElement;

        expect(button.getAttribute('aria-label')).toBe('Источник данных: User-Agent');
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
});
