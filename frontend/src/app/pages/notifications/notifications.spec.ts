import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { ActivatedRoute, convertToParamMap, provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';
import { BehaviorSubject } from 'rxjs';

import { NotificationsApi } from '../../core/api/notifications-api';
import { NotificationsStore } from '../../core/api/notifications-store';
import { NotificationsPage } from './notifications';

@Component({ template: '' })
class Stub {}

describe('NotificationsPage', () => {
    const notificationsApi = {
        list: vi.fn(),
        unreadCount: vi.fn(),
        markRead: vi.fn(),
        markAllRead: vi.fn(),
    };
    const store = {
        sync: vi.fn(),
        markRead: vi.fn(),
        markAllRead: vi.fn(),
    };
    const queryParams = new BehaviorSubject(convertToParamMap({}));
    const route = { queryParamMap: queryParams.asObservable() };
    const item = {
        id: 1,
        type: 'forum_reply',
        subject: 'Ответ в теме «PHP»',
        url: '/forum/topic/10?post=100',
        actor: 'bob',
        createdAt: '2026-01-01T12:30:00+00:00',
        readAt: null,
    };

    beforeEach(async () => {
        vi.resetAllMocks();
        queryParams.next(convertToParamMap({}));
        notificationsApi.list.mockResolvedValue({
            items: [item],
            total: 1,
            page: 1,
            perPage: 10,
            unread: 1,
        });
        store.markRead.mockResolvedValue(undefined);
        store.markAllRead.mockResolvedValue(undefined);

        await TestBed.configureTestingModule({
            imports: [NotificationsPage],
            providers: [
                { provide: NotificationsApi, useValue: notificationsApi },
                { provide: NotificationsStore, useValue: store },
                provideRouter([{ path: 'forum/topic/:id', component: Stub }]),
                { provide: ActivatedRoute, useValue: route },
                provideTaiga(),
            ],
        }).compileComponents();
    });

    it('renders notifications with unread state', async () => {
        const fixture = TestBed.createComponent(NotificationsPage);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const element = fixture.nativeElement as HTMLElement;

        expect(notificationsApi.list).toHaveBeenCalledWith(1, true);
        expect(element.querySelector('a[href="/user/profile/bob"]')?.textContent).toBe('bob');
        expect(element.querySelector('a[href="/forum/topic/10?post=100"]')?.textContent?.trim()).toBe('Ответ в теме «PHP»');
        expect(element.querySelector('[tuiBadge]')?.textContent).toContain('новое');
        expect(element.textContent).toContain('Отметить все прочитанными');

        fixture.destroy();
    });

    it('shows unread notifications by default and all notifications with unread=0', async () => {
        const fixture = TestBed.createComponent(NotificationsPage);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));

        expect(notificationsApi.list).toHaveBeenCalledWith(1, true);

        fixture.destroy();

        queryParams.next(convertToParamMap({ unread: '0' }));
        const allFixture = TestBed.createComponent(NotificationsPage);

        allFixture.detectChanges();
        await allFixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));

        expect(notificationsApi.list).toHaveBeenLastCalledWith(1, false);

        allFixture.destroy();
    });

    it('marks a notification as read on click', async () => {
        const fixture = TestBed.createComponent(NotificationsPage);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const link = fixture.nativeElement.querySelector('a[href="/forum/topic/10?post=100"]') as HTMLAnchorElement;

        link.click();
        await fixture.whenStable();

        expect(store.markRead).toHaveBeenCalledWith(1);

        fixture.detectChanges();

        expect(store.sync).toHaveBeenCalledWith(0);
        expect(fixture.nativeElement.querySelector('[tuiBadge]')).toBeNull();
        expect(fixture.nativeElement.textContent).toContain('Непрочитанных уведомлений нет.');

        fixture.destroy();
    });

    it('marks all notifications as read', async () => {
        notificationsApi.list
            .mockResolvedValueOnce({ items: [item], total: 1, page: 1, perPage: 10, unread: 1 })
            .mockResolvedValueOnce({ items: [{ ...item, readAt: '2026-01-01T13:00:00+00:00' }], total: 1, page: 1, perPage: 10, unread: 0 });

        const fixture = TestBed.createComponent(NotificationsPage);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            markAllRead(): Promise<void>;
            notice: { (): string | null };
        };

        await component.markAllRead();
        fixture.detectChanges();

        expect(store.markAllRead).toHaveBeenCalled();
        expect(component.notice()).toBe('Все уведомления отмечены как прочитанные.');
        expect(fixture.nativeElement.querySelector('[tuiBadge]')).toBeNull();

        fixture.destroy();
    });

    it('reads the page from query params', async () => {
        queryParams.next(convertToParamMap({ page: '2' }));
        const fixture = TestBed.createComponent(NotificationsPage);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));

        expect(notificationsApi.list).toHaveBeenCalledWith(2, true);

        fixture.destroy();
    });
});
