import { TestBed } from '@angular/core/testing';

import { Auth } from '../auth/auth';
import { NotificationsApi } from './notifications-api';
import { NotificationsStore } from './notifications-store';

describe('NotificationsStore', () => {
    const notificationsApi = {
        unreadCount: vi.fn(),
        markRead: vi.fn(),
        markAllRead: vi.fn(),
    };

    beforeEach(() => {
        vi.resetAllMocks();
        TestBed.configureTestingModule({
            providers: [
                { provide: NotificationsApi, useValue: notificationsApi },
                { provide: Auth, useValue: { authenticated: () => true } },
            ],
        });
    });

    it('decrements the unread counter after marking a notification as read', async () => {
        notificationsApi.markRead.mockResolvedValue(undefined);
        const store = TestBed.inject(NotificationsStore);
        store.sync(3);

        await store.markRead(7);

        expect(notificationsApi.markRead).toHaveBeenCalledWith(7);
        expect(notificationsApi.unreadCount).not.toHaveBeenCalled();
        expect(store.unread()).toBe(2);
    });

    it('does not decrement the unread counter below zero', async () => {
        notificationsApi.markRead.mockResolvedValue(undefined);
        const store = TestBed.inject(NotificationsStore);

        await store.markRead(7);

        expect(store.unread()).toBe(0);
    });
});
