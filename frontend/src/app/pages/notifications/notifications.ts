import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { TuiButton, TuiCell, TuiIcon, TuiLoader, TuiNotificationDirective, TuiTitle } from '@taiga-ui/core';
import { TuiBadge } from '@taiga-ui/kit/components/badge';
import { TuiTabs } from '@taiga-ui/kit/components/tabs';

import { NotificationResponse, NotificationType } from '../../api/generated/models';
import { describeError } from '../../core/api/problem-details';
import { NotificationsApi } from '../../core/api/notifications-api';
import { NotificationsStore } from '../../core/api/notifications-store';
import { readPage } from '../../core/router/page-query';
import { Breadcrumb, Breadcrumbs } from '../../shared/breadcrumbs/breadcrumbs';
import { Pagination } from '../../shared/pagination/pagination';
import { RelativeDatePipe } from '../../shared/relative-date/relative-date.pipe';

type NotificationFilter = 'all' | 'unread';

@Component({
    imports: [Breadcrumbs, Pagination, RelativeDatePipe, RouterLink, TuiButton, TuiCell, TuiIcon, TuiLoader, TuiNotificationDirective, TuiTabs, TuiTitle],
    selector: 'app-notifications',
    styleUrl: './notifications.css',
    templateUrl: './notifications.html',
})
export class NotificationsPage implements OnInit {
    private readonly notificationsApi = inject(NotificationsApi);
    private readonly notificationsStore = inject(NotificationsStore);
    private readonly route = inject(ActivatedRoute);
    private readonly router = inject(Router);
    private readonly destroyRef = inject(DestroyRef);

    protected readonly breadcrumbs: Breadcrumb[] = [{ label: 'Главная', link: '/' }, { label: 'Уведомления' }];
    protected readonly items = signal<NotificationResponse[]>([]);
    protected readonly total = signal(0);
    protected readonly page = signal(1);
    protected readonly perPage = signal(10);
    protected readonly unread = signal(0);
    protected readonly filter = signal<NotificationFilter>('all');
    protected readonly loading = signal(false);
    protected readonly marking = signal(false);
    protected readonly error = signal<string | null>(null);
    protected readonly notice = signal<string | null>(null);
    protected readonly activeTab = computed(() => ('unread' === this.filter() ? 0 : 1));
    private loadSequence = 0;

    private readonly typeIcons: Readonly<Record<NotificationType, string>> = {
        forum_reply: '@tui.message-circle',
        friend_add: '@tui.users',
        friend_delete: '@tui.users',
        friend_file_add: '@tui.file',
        friend_gist_add: '@tui.notebook-pen',
    };

    ngOnInit(): void {
        this.route.queryParamMap.pipe(takeUntilDestroyed(this.destroyRef)).subscribe((params) => {
            this.filter.set('0' === params.get('unread') ? 'all' : 'unread');
            this.page.set(readPage(params));
            void this.load();
        });
    }

    protected async selectFilter(index: number): Promise<void> {
        const filter: NotificationFilter = 0 === index ? 'unread' : 'all';

        if (filter === this.filter()) {
            return;
        }

        await this.router.navigate([], {
            relativeTo: this.route,
            queryParams: { unread: 'all' === filter ? '0' : null, page: null },
            queryParamsHandling: 'merge',
        });
    }

    protected async goToPage(page: number): Promise<void> {
        await this.router.navigate([], {
            relativeTo: this.route,
            queryParams: { page: page > 1 ? page : null },
            queryParamsHandling: 'merge',
        });
    }

    protected async markRead(item: NotificationResponse): Promise<void> {
        if (item.readAt) {
            return;
        }

        try {
            await this.notificationsStore.markRead(item.id);

            const unread = Math.max(0, this.unread() - 1);
            this.unread.set(unread);
            this.notificationsStore.sync(unread);

            if ('unread' === this.filter()) {
                this.items.update((items) => items.filter((current) => current.id !== item.id));
                this.total.update((total) => Math.max(0, total - 1));
            } else {
                this.items.update((items) => items.map((current) => (current.id === item.id ? { ...current, readAt: new Date().toISOString() } : current)));
            }
        } catch (error) {
            this.error.set(describeError(error));
        }
    }

    protected async markAllRead(): Promise<void> {
        this.marking.set(true);
        this.error.set(null);
        this.notice.set(null);

        try {
            await this.notificationsStore.markAllRead();
            this.notice.set('Все уведомления отмечены как прочитанные.');
            await this.load();
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.marking.set(false);
        }
    }

    protected isSpaUrl(url: string): boolean {
        return url.startsWith('/');
    }

    protected urlPath(url: string): string {
        return url.split('?')[0];
    }

    protected urlQuery(url: string): Record<string, string> {
        const query = url.split('?')[1];

        if (!query) {
            return {};
        }

        return Object.fromEntries(new URLSearchParams(query).entries());
    }

    protected iconFor(type: NotificationType): string {
        return this.typeIcons[type];
    }

    private async load(): Promise<void> {
        const sequence = ++this.loadSequence;

        this.loading.set(true);
        this.error.set(null);

        try {
            const data = await this.notificationsApi.list(this.page(), 'unread' === this.filter());

            if (sequence !== this.loadSequence) {
                return;
            }

            this.items.set(data.items);
            this.total.set(data.total);
            this.page.set(data.page);
            this.perPage.set(data.perPage);
            this.unread.set(data.unread);
            this.notificationsStore.sync(data.unread);
        } catch (error) {
            if (sequence !== this.loadSequence) {
                return;
            }

            this.items.set([]);
            this.total.set(0);
            this.error.set(describeError(error));
        } finally {
            if (sequence === this.loadSequence) {
                this.loading.set(false);
            }
        }
    }
}
