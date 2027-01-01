import { Injectable, inject } from '@angular/core';

import { Api } from '../../api/generated/api';
import { getApiNotificationList, getApiNotificationUnreadCount, postApiNotificationRead, postApiNotificationReadAll } from '../../api/generated/functions';
import { NotificationCountResponse, NotificationListResponse } from '../../api/generated/models';

@Injectable({ providedIn: 'root' })
export class NotificationsApi {
    private readonly api = inject(Api);

    list(page = 1, unread = false): Promise<NotificationListResponse> {
        return this.api.invoke(getApiNotificationList, { page, unread });
    }

    unreadCount(): Promise<NotificationCountResponse> {
        return this.api.invoke(getApiNotificationUnreadCount, {});
    }

    async markRead(id: number): Promise<void> {
        await this.api.invoke(postApiNotificationRead, { id: String(id) });
    }

    async markAllRead(): Promise<void> {
        await this.api.invoke(postApiNotificationReadAll, {});
    }
}
