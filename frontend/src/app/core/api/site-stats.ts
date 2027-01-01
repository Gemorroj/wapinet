import { Injectable, inject, signal } from '@angular/core';

import { HomeResponse } from '../../api/generated/models';
import { HomeApi } from './home-api';

/**
 * Home page counters are requested once per application session and shared
 * through a signal.
 */
@Injectable({ providedIn: 'root' })
export class SiteStats {
    private readonly homeApi = inject(HomeApi);
    private readonly state = signal<HomeResponse | null>(null);
    private pending: Promise<void> | null = null;

    readonly value = this.state.asReadonly();

    load(): Promise<void> {
        if (null === this.pending) {
            this.pending = this.homeApi
                .stats()
                .then((stats) => {
                    this.state.set(stats);
                })
                .catch(() => {
                    this.pending = null;
                });
        }

        return this.pending;
    }
}
