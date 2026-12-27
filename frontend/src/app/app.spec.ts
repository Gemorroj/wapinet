import { WritableSignal, signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';

import { App } from './app';
import { Auth } from './core/auth/auth';
import { OnlineApi } from './core/api/online-api';
import { OnlinePageTracker } from './core/api/online-page-tracker';

describe('App', () => {
    let authenticated: WritableSignal<boolean>;
    let admin: WritableSignal<boolean>;
    let count: ReturnType<typeof vi.fn>;
    let startPageTracker: ReturnType<typeof vi.fn>;

    beforeEach(async () => {
        authenticated = signal(false);
        admin = signal(false);
        count = vi.fn().mockResolvedValue({ count: 5 });
        startPageTracker = vi.fn();

        await TestBed.configureTestingModule({
            imports: [App],
            providers: [
                { provide: Auth, useValue: { authenticated, user: signal(null), isAdmin: admin, logout: vi.fn() } },
                { provide: OnlineApi, useValue: { count } },
                { provide: OnlinePageTracker, useValue: { start: startPageTracker } },
                provideRouter([]),
                provideTaiga(),
            ],
        }).compileComponents();
    });

    it('renders main navigation and the online counter', async () => {
        const fixture = TestBed.createComponent(App);

        await fixture.whenStable();
        fixture.detectChanges();

        const text = fixture.nativeElement.textContent as string;

        expect(fixture.nativeElement.querySelectorAll('.app-nav a')).toHaveLength(6);
        expect(fixture.nativeElement.querySelector('.app-ribbon img')?.getAttribute('src')).toBe('/resources/georg_lent_200.png');
        expect(text).toContain('Файлообменник');
        expect(text).toContain('Форум');
        expect(text).toContain('Онлайн: 5');
        expect(count).toHaveBeenCalledTimes(1);
        expect(fixture.nativeElement.querySelector('.app-skip-link')?.getAttribute('href')).toBe('#main-content');
    });

    it('starts tracking the current page', async () => {
        const fixture = TestBed.createComponent(App);

        await fixture.whenStable();

        expect(startPageTracker).toHaveBeenCalledTimes(1);
    });

    it('refreshes the online counter periodically', async () => {
        const intervalSpy = vi.spyOn(globalThis, 'setInterval');
        const fixture = TestBed.createComponent(App);

        await fixture.whenStable();
        fixture.detectChanges();

        const interval = intervalSpy.mock.calls.find(([, delay]) => delay === 60_000);
        expect(interval).toBeDefined();

        count.mockResolvedValueOnce({ count: 7 });
        (interval![0] as () => void)();
        await fixture.whenStable();
        fixture.detectChanges();

        expect(count).toHaveBeenCalledTimes(2);
        expect(fixture.nativeElement.textContent as string).toContain('Онлайн: 7');

        fixture.destroy();
        intervalSpy.mockRestore();
    });

    it('shows the administration link for administrators', async () => {
        authenticated.set(true);
        admin.set(true);

        const fixture = TestBed.createComponent(App);

        await fixture.whenStable();
        fixture.detectChanges();

        const link = fixture.nativeElement.querySelector('.app-user a[href="/admin"]') as HTMLAnchorElement | null;

        expect(link?.textContent).toContain('Админка');
    });

    it('switches the theme', async () => {
        const fixture = TestBed.createComponent(App);

        await fixture.whenStable();
        fixture.detectChanges();

        const button = fixture.nativeElement.querySelector('.app-theme') as HTMLButtonElement;
        const initial = document.documentElement.getAttribute('tuiTheme');

        button.click();
        fixture.detectChanges();

        expect(document.documentElement.getAttribute('tuiTheme')).not.toBe(initial);
    });
});
