import { Injectable, inject, signal } from '@angular/core';

import { NotificationsApi } from './notifications-api';
import { Auth } from '../auth/auth';

@Injectable({ providedIn: 'root' })
export class NotificationsStore {
    private readonly notificationsApi = inject(NotificationsApi);
    private readonly auth = inject(Auth);

    readonly unread = signal(0);

    async refresh(): Promise<void> {
        if (!this.auth.authenticated()) {
            this.unread.set(0);

            return;
        }

        try {
            const response = await this.notificationsApi.unreadCount();

            this.unread.set(response.unread);
        } catch {
            // The badge is optional; keep the last known value when the request fails.
        }
    }

    clear(): void {
        this.unread.set(0);
    }

    sync(unread: number): void {
        this.unread.set(unread);
    }

    async markRead(id: number): Promise<void> {
        await this.notificationsApi.markRead(id);
        this.unread.update((unread) => Math.max(0, unread - 1));
    }

    async markAllRead(): Promise<void> {
        await this.notificationsApi.markAllRead();

        this.unread.set(0);
    }
}
