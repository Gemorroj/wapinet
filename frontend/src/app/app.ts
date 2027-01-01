import { Component, OnDestroy, OnInit, effect, inject, signal } from '@angular/core';
import { Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { TUI_DARK_MODE, TuiButton, TuiDataList, TuiDropdown, TuiIcon, TuiLink, TuiRoot } from '@taiga-ui/core';
import { TuiBadge } from '@taiga-ui/kit/components/badge';

import { Auth } from './core/auth/auth';
import { YandexMetrika } from './core/analytics/yandex-metrika';
import { NotificationsStore } from './core/api/notifications-store';
import { OnlinePageTracker } from './core/api/online-page-tracker';
import { OnlineStats } from './core/api/online-stats';

const ONLINE_REFRESH_INTERVAL = 60_000;

interface NavItem {
    readonly label: string;
    readonly link: string;
    readonly external?: boolean;
}

@Component({
    imports: [RouterLink, RouterLinkActive, RouterOutlet, TuiBadge, TuiButton, TuiDataList, TuiDropdown, TuiIcon, TuiLink, TuiRoot],
    selector: 'app-root',
    styleUrl: './app.css',
    templateUrl: './app.html',
})
export class App implements OnInit, OnDestroy {
    protected readonly auth = inject(Auth);
    protected readonly notifications = inject(NotificationsStore);
    protected readonly dark = inject(TUI_DARK_MODE);
    private readonly router = inject(Router);
    private readonly onlinePageTracker = inject(OnlinePageTracker);
    private readonly onlineStats = inject(OnlineStats);
    private readonly yandexMetrika = inject(YandexMetrika);
    private readonly onWindowFocus = (): void => {
        void this.notifications.refresh();
    };
    private readonly onVisibilityChange = (): void => {
        if ('visible' === document.visibilityState) {
            void this.notifications.refresh();
        }
    };
    private refreshTimer: ReturnType<typeof setInterval> | null = null;

    protected readonly navItems: readonly NavItem[] = [
        { label: 'Главная', link: '/' },
        { label: 'Файлообменник', link: '/files' },
        { label: 'Форум', link: '/forum' },
        { label: 'Блоги', link: '/gist' },
        { label: 'Гостевая', link: '/guestbook' },
        { label: 'Новости', link: '/news' },
    ];
    protected readonly online = this.onlineStats.value;
    protected readonly menuOpen = signal(false);
    protected readonly userMenuOpen = signal(false);

    constructor() {
        effect(() => {
            document.documentElement.setAttribute('tuiTheme', this.dark() ? 'dark' : 'light');
        });

        effect(() => {
            if (this.auth.authenticated()) {
                void this.notifications.refresh();
            } else {
                this.notifications.clear();
            }
        });
    }

    async ngOnInit(): Promise<void> {
        this.onlinePageTracker.start();
        this.yandexMetrika.start();
        window.addEventListener('focus', this.onWindowFocus);
        document.addEventListener('visibilitychange', this.onVisibilityChange);
        await this.onlineStats.load();
        this.refreshTimer = setInterval(() => void this.onlineStats.refresh(), ONLINE_REFRESH_INTERVAL);
    }

    ngOnDestroy(): void {
        window.removeEventListener('focus', this.onWindowFocus);
        document.removeEventListener('visibilitychange', this.onVisibilityChange);

        if (null !== this.refreshTimer) {
            clearInterval(this.refreshTimer);
        }
    }

    protected closeMenu(): void {
        this.menuOpen.set(false);
    }

    protected closeUserMenu(): void {
        this.userMenuOpen.set(false);
    }

    protected toggleTheme(): void {
        this.dark.update((value) => !value);
    }

    protected async logout(): Promise<void> {
        this.closeMenu();
        this.closeUserMenu();
        await this.auth.logout();
        await this.router.navigateByUrl('/');
    }
}
