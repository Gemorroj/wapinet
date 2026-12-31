import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { TuiRoot, provideTaiga, tuiHintOptionsProvider } from '@taiga-ui/core';

import { OnlineApi } from '../../core/api/online-api';
import { Online } from './online';

@Component({
    imports: [Online, TuiRoot],
    template: `<tui-root><app-online /></tui-root>`,
})
class TestHost {}

describe('Online', () => {
    const list = vi.fn().mockResolvedValue({
        items: [
            {
                id: 1,
                datetime: '2026-01-01T12:00:00+00:00',
                browser: 'Firefox',
                ip: null,
                path: null,
            },
            {
                id: 2,
                datetime: '2026-01-01T12:01:00+00:00',
                browser: 'Chrome',
                ip: '185.140.247.122',
                path: '/files',
                geo: {
                    country: 'Чехия',
                    countryCode: 'CZ',
                    city: 'Прага',
                    inEuropeanUnion: true,
                },
            },
        ],
        count: 2,
    });

    beforeEach(async () => {
        await TestBed.configureTestingModule({
            imports: [Online, TestHost],
            providers: [{ provide: OnlineApi, useValue: { list } }, provideRouter([]), provideTaiga(), tuiHintOptionsProvider({ showDelay: 0, hideDelay: 0 })],
        }).compileComponents();
    });

    it('renders online sessions with visitor details in a hint', async () => {
        const fixture = TestBed.createComponent(TestHost);

        await fixture.whenStable();
        fixture.detectChanges();

        const text = fixture.nativeElement.textContent as string;

        expect(text).toContain('Всего: 2');
        expect(text).toContain('Firefox');
        expect(text).toContain('Chrome');
        expect(text).toContain('Чехия (CZ), Прага');
        expect(text).toContain('/files');
        expect(text).toContain('Обновлено:');
        expect(fixture.nativeElement.querySelectorAll('app-info-hint')).toHaveLength(1);

        const flags = fixture.nativeElement.querySelectorAll('.online__flag') as NodeListOf<HTMLImageElement>;
        expect(flags.length).toBe(1);
        expect(flags[0].src).toContain('/flags/cz.svg');
        expect(flags[0].alt).toBe('Чехия (CZ), Прага');

        const hintButton = fixture.nativeElement.querySelector('app-info-hint button') as HTMLButtonElement;
        expect(hintButton.getAttribute('aria-label')).toBe('Данные посетителя');

        const trigger = fixture.nativeElement.querySelector('app-info-hint .info-hint__trigger') as HTMLElement;
        trigger.dispatchEvent(new MouseEvent('mouseenter'));
        await vi.waitFor(() => {
            fixture.detectChanges();
            expect(document.querySelector('tui-hint')?.textContent).toContain('185.140.247.122');
        });

        const info = document.querySelector('tui-hint') as HTMLElement;

        expect(info.textContent).toContain('Страна');
        expect(info.textContent).toContain('Чехия (CZ)');
        expect(info.textContent).toContain('Город');
        expect(info.textContent).toContain('Прага');
        expect(info.textContent).not.toContain('/files');
        expect(info.textContent).not.toContain('Страница');
        expect(info.querySelector('a[href*="query=185.140.247.122"]')).toBeTruthy();

        fixture.destroy();
    });
});
