import { Injectable, OnDestroy, inject } from '@angular/core';
import { NavigationEnd, Router } from '@angular/router';
import { Subscription, filter } from 'rxjs';

import { API_URL } from './api-url';

const HEARTBEAT_INTERVAL = 60_000;

/**
 * Reports the active SPA route with a beacon because client-side navigation
 * does not request the page from the server.
 */
@Injectable({ providedIn: 'root' })
export class OnlinePageTracker implements OnDestroy {
    private readonly router = inject(Router);
    private readonly apiUrl = inject(API_URL);
    private subscription: Subscription | null = null;
    private heartbeat: ReturnType<typeof setInterval> | null = null;

    start(): void {
        if (null !== this.subscription) {
            return;
        }

        this.subscription = this.router.events
            .pipe(filter((event): event is NavigationEnd => event instanceof NavigationEnd))
            .subscribe((event) => this.report(event.urlAfterRedirects));
        this.heartbeat = setInterval(() => this.report(this.router.url), HEARTBEAT_INTERVAL);
        document.addEventListener('visibilitychange', this.onVisibilityChange);

        if (this.router.navigated) {
            this.report(this.router.url);
        }
    }

    ngOnDestroy(): void {
        this.subscription?.unsubscribe();
        this.subscription = null;

        if (null !== this.heartbeat) {
            clearInterval(this.heartbeat);
            this.heartbeat = null;
        }

        document.removeEventListener('visibilitychange', this.onVisibilityChange);
    }

    private readonly onVisibilityChange = (): void => {
        if (!document.hidden) {
            this.report(this.router.url);
        }
    };

    private report(url: string): void {
        if (document.hidden) {
            return;
        }

        const path = [...(url.split(/[?#]/, 1)[0] || '/')].slice(0, 255).join('');
        const body = new Blob([JSON.stringify({ path })], { type: 'application/json' });

        navigator.sendBeacon(`${this.apiUrl}/online/visit`, body);
    }
}
