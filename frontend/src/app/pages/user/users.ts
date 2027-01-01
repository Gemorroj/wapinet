import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import { TuiButton, TuiIcon, TuiInput, TuiLoader, TuiNotificationDirective } from '@taiga-ui/core';

import { UserListItem } from '../../api/generated/models';
import { describeError } from '../../core/api/problem-details';
import { UsersApi } from '../../core/api/users-api';
import { Breadcrumb, Breadcrumbs } from '../../shared/breadcrumbs/breadcrumbs';
import { Pagination } from '../../shared/pagination/pagination';
import { UserList } from './user-list/user-list';
import { readPage } from '../../core/router/page-query';

@Component({
    imports: [Pagination, Breadcrumbs, FormsModule, TuiButton, TuiIcon, TuiInput, TuiLoader, TuiNotificationDirective, UserList],
    selector: 'app-users',
    styleUrl: './users.css',
    templateUrl: './users.html',
})
export class Users implements OnInit {
    private readonly usersApi = inject(UsersApi);
    private readonly route = inject(ActivatedRoute);
    private readonly router = inject(Router);
    private readonly destroyRef = inject(DestroyRef);

    protected readonly breadcrumbs: Breadcrumb[] = [{ label: 'Главная', link: '/' }, { label: 'Пользователи' }];
    protected readonly items = signal<UserListItem[]>([]);
    protected readonly total = signal(0);
    protected readonly page = signal(1);
    protected readonly perPage = signal(10);
    protected readonly search = signal('');
    protected readonly hasSearch = computed(() => '' !== this.search().trim());
    protected readonly loading = signal(false);
    protected readonly error = signal<string | null>(null);
    private loadSequence = 0;

    ngOnInit(): void {
        this.route.queryParamMap.pipe(takeUntilDestroyed(this.destroyRef)).subscribe((params) => {
            this.search.set(params.get('search') ?? '');
            this.page.set(readPage(params));
            void this.load();
        });
    }

    protected async submitSearch(): Promise<void> {
        await this.router.navigate([], {
            queryParams: { search: this.search().trim() || null, page: null },
            queryParamsHandling: 'merge',
        });
    }

    protected async resetSearch(): Promise<void> {
        this.search.set('');
        await this.router.navigate([], {
            queryParams: { search: null, page: null },
            queryParamsHandling: 'merge',
        });
    }

    protected async goToPage(page: number): Promise<void> {
        await this.router.navigate([], { queryParams: { page }, queryParamsHandling: 'merge' });
    }

    private async load(): Promise<void> {
        const sequence = ++this.loadSequence;

        this.loading.set(true);
        this.error.set(null);

        try {
            const data = await this.usersApi.list({ filter: { search: this.search().trim() || undefined }, page: this.page() });

            if (sequence !== this.loadSequence) {
                return;
            }

            this.items.set(data.items);
            this.total.set(data.total);
            this.perPage.set(data.perPage);
            this.page.set(data.page);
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
