import { DatePipe } from '@angular/common';
import { Component, DestroyRef, OnInit, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { TuiBadge } from '@taiga-ui/kit/components/badge';
import { TuiButton, TuiCell, TuiHintDirective, TuiIcon, TuiInput, TuiLink, TuiLoader, TuiNotificationDirective, TuiTitle } from '@taiga-ui/core';

import { AdminUserListItem } from '../../../api/generated/models';
import { UsersApi } from '../../../core/api/users-api';
import { describeError } from '../../../core/api/problem-details';
import { readPage, readQueryString } from '../../../core/router/page-query';
import { ActionMenu, ActionMenuItem } from '../../../shared/action-menu/action-menu';
import { Breadcrumb, Breadcrumbs } from '../../../shared/breadcrumbs/breadcrumbs';
import { ConfirmDialog } from '../../../shared/confirm-dialog/confirm-dialog';
import { Pagination } from '../../../shared/pagination/pagination';

@Component({
    imports: [
        ActionMenu,
        Breadcrumbs,
        ConfirmDialog,
        DatePipe,
        FormsModule,
        Pagination,
        RouterLink,
        TuiBadge,
        TuiButton,
        TuiCell,
        TuiHintDirective,
        TuiIcon,
        TuiInput,
        TuiLink,
        TuiLoader,
        TuiNotificationDirective,
        TuiTitle,
    ],
    selector: 'app-admin-users-list',
    styleUrl: './users-list.css',
    templateUrl: './users-list.html',
})
export class AdminUsersList implements OnInit {
    private readonly usersApi = inject(UsersApi);
    private readonly route = inject(ActivatedRoute);
    private readonly destroyRef = inject(DestroyRef);
    protected readonly router = inject(Router);

    protected readonly breadcrumbs: Breadcrumb[] = [{ label: 'Главная', link: '/' }, { label: 'Админка', link: '/admin' }, { label: 'Пользователи' }];
    protected readonly items = signal<AdminUserListItem[]>([]);
    protected readonly total = signal(0);
    protected readonly page = signal(1);
    protected readonly perPage = signal(50);
    protected readonly loading = signal(false);
    protected readonly error = signal<string | null>(null);
    protected readonly notice = signal<string | null>(null);
    protected readonly pendingDelete = signal<number | null>(null);
    protected readonly deleting = signal(false);
    protected readonly q = signal('');
    private loadSequence = 0;

    ngOnInit(): void {
        this.route.queryParamMap.pipe(takeUntilDestroyed(this.destroyRef)).subscribe((params) => {
            this.page.set(readPage(params));
            this.q.set(readQueryString(params, 'q'));
            void this.load();
        });
    }

    protected async search(): Promise<void> {
        await this.router.navigate([], {
            relativeTo: this.route,
            queryParams: { q: this.q().trim() || null, page: null },
            queryParamsHandling: 'merge',
        });
    }

    protected async resetSearch(): Promise<void> {
        this.q.set('');
        await this.router.navigate([], {
            relativeTo: this.route,
            queryParams: { q: null, page: null },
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

    protected rowActions(item: AdminUserListItem): readonly ActionMenuItem[] {
        return [
            {
                id: 'edit',
                label: 'Редактировать',
                link: ['/admin/users', item.id, 'edit'],
                queryParams: { returnUrl: this.router.url },
            },
            { id: 'delete', label: 'Удалить', destructive: true },
        ];
    }

    protected onRowAction(item: AdminUserListItem, action: string): void {
        if ('delete' === action) {
            this.pendingDelete.set(item.id);
        }
    }

    protected onDeleteOpenChange(open: boolean): void {
        if (!open) {
            this.pendingDelete.set(null);
        }
    }

    protected async confirmPendingDelete(): Promise<void> {
        const id = this.pendingDelete();

        if (null !== id) {
            await this.remove(id);
        }
    }

    protected async remove(id: number): Promise<void> {
        this.deleting.set(true);
        this.error.set(null);
        this.notice.set(null);

        try {
            await this.usersApi.adminDelete(id);
            this.notice.set('Пользователь удалён.');
            await this.load();
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.deleting.set(false);
            this.pendingDelete.set(null);
        }
    }

    private async load(): Promise<void> {
        const sequence = ++this.loadSequence;

        this.loading.set(true);
        this.error.set(null);

        try {
            const result = await this.usersApi.adminList({ q: this.q().trim() || null, page: this.page() });

            if (sequence !== this.loadSequence) {
                return;
            }

            this.items.set(result.items);
            this.total.set(result.total);
            this.perPage.set(result.perPage);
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
