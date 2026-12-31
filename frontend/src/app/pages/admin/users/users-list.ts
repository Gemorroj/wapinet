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
import { Breadcrumb, Breadcrumbs } from '../../../shared/breadcrumbs/breadcrumbs';
import { Pagination } from '../../../shared/pagination/pagination';

@Component({
    imports: [
        Breadcrumbs,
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
    protected readonly q = signal('');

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

    protected async remove(id: number): Promise<void> {
        this.error.set(null);
        this.notice.set(null);

        try {
            await this.usersApi.adminDelete(id);
            this.pendingDelete.set(null);
            this.notice.set('Пользователь удалён.');
            await this.load();
        } catch (error) {
            this.error.set(describeError(error));
        }
    }

    private async load(): Promise<void> {
        this.loading.set(true);
        this.error.set(null);

        try {
            const result = await this.usersApi.adminList({ q: this.q().trim() || null, page: this.page() });

            this.items.set(result.items);
            this.total.set(result.total);
            this.perPage.set(result.perPage);
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.loading.set(false);
        }
    }
}
