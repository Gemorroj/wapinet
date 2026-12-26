import { Injectable, inject, signal } from '@angular/core';

import { OnlineApi } from './online-api';

/**
 * The online counter is shown in the global footer, so it is loaded once and
 * shared through a signal, with manual refresh for periodic polling.
 */
@Injectable({ providedIn: 'root' })
export class OnlineStats {
    private readonly onlineApi = inject(OnlineApi);
    private readonly state = signal<number | null>(null);
    private pending: Promise<void> | null = null;

    readonly value = this.state.asReadonly();

    load(): Promise<void> {
        this.pending ??= this.request();

        return this.pending;
    }

    refresh(): Promise<void> {
        this.pending = null;

        return this.load();
    }

    private request(): Promise<void> {
        return this.onlineApi
            .count()
            .then((data) => this.state.set(data.count))
            .catch(() => undefined);
    }
}
