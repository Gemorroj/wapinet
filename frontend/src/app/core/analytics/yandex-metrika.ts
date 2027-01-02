import { Injectable, OnDestroy, inject } from '@angular/core';
import { NavigationEnd, Router } from '@angular/router';
import { Subscription, filter } from 'rxjs';

const COUNTER_ID = 26376855;

declare global {
    interface Window {
        ym?: (...args: unknown[]) => void;
    }
}

/**
 * Reports page views to Yandex Metrika on every route change: the counter is
 * initialized with defer: true, so it does not send the initial view itself.
 */
@Injectable({ providedIn: 'root' })
export class YandexMetrika implements OnDestroy {
    private readonly router = inject(Router);
    private subscription: Subscription | null = null;

    start(): void {
        if (null !== this.subscription) {
            return;
        }

        this.subscription = this.router.events.pipe(filter((event): event is NavigationEnd => event instanceof NavigationEnd)).subscribe((event) => {
            this.hit(event.urlAfterRedirects);
        });

        if (this.router.navigated) {
            this.hit(this.router.url);
        }
    }

    ngOnDestroy(): void {
        this.subscription?.unsubscribe();
        this.subscription = null;
    }

    private hit(url: string): void {
        window.ym?.(COUNTER_ID, 'hit', url);
    }
}
