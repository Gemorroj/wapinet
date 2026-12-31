import { DatePipe } from '@angular/common';
import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { TuiButton, TuiCell, TuiIcon, TuiInput, TuiLink, TuiLoader, TuiNotificationDirective, TuiTextfield, TuiTitle } from '@taiga-ui/core';
import { combineLatest } from 'rxjs';

import { GistListItem } from '../../api/generated/models';
import { Auth } from '../../core/auth/auth';
import { GistsApi, GistSort } from '../../core/api/gists-api';
import { readPage } from '../../core/router/page-query';
import { describeError } from '../../core/api/problem-details';
import { Breadcrumb, Breadcrumbs } from '../../shared/breadcrumbs/breadcrumbs';
import { SortMenu, SortOption } from '../../shared/sort-menu/sort-menu';
import { Pagination } from '../../shared/pagination/pagination';
import { UserAvatar } from '../../shared/user-avatar/user-avatar';

const SORTS: SortOption<GistSort>[] = [
    { value: 'newest', label: 'Сначала новые' },
    { value: 'oldest', label: 'Сначала старые' },
    { value: 'relevance', label: 'По релевантности' },
];

@Component({
    imports: [
        SortMenu,
        Pagination,
        Breadcrumbs,
        FormsModule,
        DatePipe,
        RouterLink,
        TuiButton,
        TuiCell,
        TuiIcon,
        TuiInput,
        TuiLink,
        TuiLoader,
        TuiNotificationDirective,
        TuiTextfield,
        TuiTitle,
        UserAvatar,
    ],
    selector: 'app-gists',
    styleUrl: './gists.css',
    templateUrl: './gists.html',
})
export class Gists implements OnInit {
    protected readonly auth = inject(Auth);
    private readonly gistsApi = inject(GistsApi);
    private readonly route = inject(ActivatedRoute);
    private readonly router = inject(Router);
    private readonly destroyRef = inject(DestroyRef);

    protected readonly sorts = SORTS;
    protected readonly username = signal<string | null>(null);
    protected readonly items = signal<GistListItem[]>([]);
    protected readonly total = signal(0);
    protected readonly page = signal(1);
    protected readonly perPage = signal(20);
    protected readonly loading = signal(false);
    protected readonly error = signal<string | null>(null);
    protected readonly searchText = signal('');
    protected readonly sort = signal<GistSort>('newest');

    protected readonly title = computed(() => {
        const username = this.username();

        if (null !== username) {
            return `Блог: ${username}`;
        }

        return 'Блоги';
    });
    protected readonly breadcrumbs = computed<Breadcrumb[]>(() => {
        const items: Breadcrumb[] = [
            { label: 'Главная', link: '/' },
            { label: 'Блоги', link: '/gist' },
        ];
        const username = this.username();

        if (null !== username) {
            items.push({ label: username });
        }

        return items;
    });
    protected readonly hasSearch = computed(() => '' !== this.searchText().trim());

    ngOnInit(): void {
        combineLatest([this.route.paramMap, this.route.queryParamMap])
            .pipe(takeUntilDestroyed(this.destroyRef))
            .subscribe(([params, query]) => {
                this.username.set(params.get('username'));
                this.searchText.set(query.get('q') ?? '');

                const sort = query.get('sort');

                this.sort.set(sort === 'oldest' || sort === 'relevance' ? sort : 'newest');
                this.page.set(readPage(query));
                void this.load();
            });
    }

    protected async search(): Promise<void> {
        await this.router.navigate([], {
            relativeTo: this.route,
            queryParams: this.queryParams(),
            queryParamsHandling: 'merge',
        });
    }

    protected selectSort(value: string): void {
        const option = SORTS.find((item) => item.value === value);

        if (!option) {
            return;
        }

        this.sort.set(option.value);
        void this.search();
    }

    protected async resetSearch(): Promise<void> {
        this.searchText.set('');
        await this.router.navigate([], {
            relativeTo: this.route,
            queryParams: { q: null, page: null },
            queryParamsHandling: 'merge',
        });
    }

    protected async goToPage(page: number): Promise<void> {
        await this.router.navigate([], {
            relativeTo: this.route,
            queryParams: { page },
            queryParamsHandling: 'merge',
        });
    }

    private queryParams(): {
        q: string | null;
        sort: GistSort | null;
        page: null;
    } {
        return {
            q: this.searchText().trim() || null,
            sort: 'newest' === this.sort() ? null : this.sort(),
            page: null,
        };
    }

    private async load(): Promise<void> {
        this.loading.set(true);
        this.error.set(null);

        try {
            const result = await this.gistsApi.list({
                filter: {
                    q: this.searchText().trim() || null,
                    user: this.username(),
                },
                page: this.page(),
                sort: this.sort(),
            });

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
