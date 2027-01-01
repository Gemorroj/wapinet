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
 * Reports client-side navigations to Yandex Metrika because the counter
 * initialized in index.html only tracks the initial page load.
 */
@Injectable({ providedIn: 'root' })
export class YandexMetrika implements OnDestroy {
    private readonly router = inject(Router);
    private subscription: Subscription | null = null;
    private skipInitialNavigation = false;

    start(): void {
        if (null !== this.subscription) {
            return;
        }

        this.skipInitialNavigation = !this.router.navigated;

        this.subscription = this.router.events.pipe(filter((event): event is NavigationEnd => event instanceof NavigationEnd)).subscribe((event) => {
            if (this.skipInitialNavigation) {
                this.skipInitialNavigation = false;

                return;
            }

            window.ym?.(COUNTER_ID, 'hit', event.urlAfterRedirects);
        });
    }

    ngOnDestroy(): void {
        this.subscription?.unsubscribe();
        this.subscription = null;
    }
}
