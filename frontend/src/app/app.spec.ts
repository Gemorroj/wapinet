import { WritableSignal, signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';

import { App } from './app';
import { Auth } from './core/auth/auth';
import { NotificationsStore } from './core/api/notifications-store';
import { YandexMetrika } from './core/analytics/yandex-metrika';
import { OnlineApi } from './core/api/online-api';
import { OnlinePageTracker } from './core/api/online-page-tracker';

describe('App', () => {
    let authenticated: WritableSignal<boolean>;
    let admin: WritableSignal<boolean>;
    let unread: WritableSignal<number>;
    let refreshNotifications: ReturnType<typeof vi.fn>;
    let count: ReturnType<typeof vi.fn>;
    let startPageTracker: ReturnType<typeof vi.fn>;
    let startMetrika: ReturnType<typeof vi.fn>;

    beforeEach(async () => {
        authenticated = signal(false);
        admin = signal(false);
        unread = signal(0);
        refreshNotifications = vi.fn();
        count = vi.fn().mockResolvedValue({ count: 5 });
        startPageTracker = vi.fn();
        startMetrika = vi.fn();

        await TestBed.configureTestingModule({
            imports: [App],
            providers: [
                { provide: Auth, useValue: { authenticated, user: signal({ username: 'alice' }), isAdmin: admin, logout: vi.fn() } },
                {
                    provide: NotificationsStore,
                    useValue: { unread, refresh: refreshNotifications, clear: vi.fn(), markRead: vi.fn(), markAllRead: vi.fn() },
                },
                { provide: OnlineApi, useValue: { count } },
                { provide: OnlinePageTracker, useValue: { start: startPageTracker } },
                { provide: YandexMetrika, useValue: { start: startMetrika } },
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
        expect(startMetrika).toHaveBeenCalledTimes(1);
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

    it('moves account actions into the user menu', async () => {
        authenticated.set(true);
        admin.set(true);

        const fixture = TestBed.createComponent(App);

        await fixture.whenStable();
        fixture.detectChanges();

        expect(fixture.nativeElement.querySelector('.app-user a[href="/admin"]')).toBeNull();

        const button = fixture.nativeElement.querySelector('.app-user .app-user__menu') as HTMLButtonElement | null;

        expect(button).not.toBeNull();
        expect(button?.textContent).toContain('alice');
        button?.click();
        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const links = Array.from(document.querySelectorAll('a[href="/admin"]')) as HTMLAnchorElement[];

        expect(links.some((link) => link.textContent?.includes('Админка'))).toBe(true);

        fixture.destroy();
    });

    it('shows the notifications bell with the unread count', async () => {
        authenticated.set(true);
        unread.set(3);

        const fixture = TestBed.createComponent(App);

        await fixture.whenStable();
        fixture.detectChanges();

        const link = fixture.nativeElement.querySelector('.app-user a[href="/notifications"]') as HTMLAnchorElement | null;

        expect(link).not.toBeNull();
        expect(link?.textContent).toContain('3');
        expect(refreshNotifications).toHaveBeenCalled();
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
