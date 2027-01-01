import { DatePipe } from '@angular/common';
import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { TuiButton, TuiCell, TuiIcon, TuiInput, TuiLink, TuiLoader, TuiNotificationDirective, TuiTextfield, TuiTitle } from '@taiga-ui/core';
import { TuiBadge } from '@taiga-ui/kit/components/badge';
import { TuiChip } from '@taiga-ui/kit/components/chip';

import { GistListItem } from '../../api/generated/models';
import { Auth } from '../../core/auth/auth';
import { GistsApi, GistSort } from '../../core/api/gists-api';
import { readPage } from '../../core/router/page-query';
import { describeError } from '../../core/api/problem-details';
import { Breadcrumb, Breadcrumbs } from '../../shared/breadcrumbs/breadcrumbs';
import { FilterDrawer } from '../../shared/filter-drawer/filter-drawer';
import { SortMenu, SortOption } from '../../shared/sort-menu/sort-menu';
import { Pagination } from '../../shared/pagination/pagination';
import { UserAvatar } from '../../shared/user-avatar/user-avatar';

type FilterKey = 'user';

interface ActiveFilter {
    key: FilterKey;
    label: string;
}

const SORTS: SortOption<GistSort>[] = [
    { value: 'newest', label: 'Сначала новые' },
    { value: 'oldest', label: 'Сначала старые' },
    { value: 'relevance', label: 'По релевантности' },
];

@Component({
    imports: [
        FilterDrawer,
        SortMenu,
        Pagination,
        Breadcrumbs,
        FormsModule,
        DatePipe,
        RouterLink,
        TuiBadge,
        TuiButton,
        TuiCell,
        TuiChip,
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
    protected readonly breadcrumbs: Breadcrumb[] = [
        { label: 'Главная', link: '/' },
        { label: 'Блоги', link: '/gist' },
    ];
    protected readonly items = signal<GistListItem[]>([]);
    protected readonly total = signal(0);
    protected readonly page = signal(1);
    protected readonly perPage = signal(20);
    protected readonly loading = signal(false);
    protected readonly error = signal<string | null>(null);
    protected readonly searchText = signal('');
    protected readonly sort = signal<GistSort>('newest');
    protected readonly author = signal('');
    protected readonly filtersOpen = signal(false);
    private loadSequence = 0;

    protected readonly activeFilters = computed<ActiveFilter[]>(() => {
        const author = this.author().trim();

        return '' !== author ? [{ key: 'user', label: `Пользователь: ${author}` }] : [];
    });
    protected readonly activeFilterCount = computed(() => this.activeFilters().length);
    protected readonly hasActiveFilters = computed(() => this.activeFilters().length > 0 || '' !== this.searchText().trim());

    ngOnInit(): void {
        this.route.queryParamMap.pipe(takeUntilDestroyed(this.destroyRef)).subscribe((query) => {
            this.searchText.set(query.get('q') ?? '');
            this.author.set(query.get('user') ?? '');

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

    protected async applyFilters(): Promise<void> {
        this.filtersOpen.set(false);
        await this.search();
    }

    protected async removeFilter(key: FilterKey): Promise<void> {
        if ('user' === key) {
            this.author.set('');
        }

        await this.search();
    }

    protected async resetFilters(): Promise<void> {
        this.searchText.set('');
        this.author.set('');
        this.sort.set('newest');
        this.filtersOpen.set(false);
        await this.search();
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
        user: string | null;
        page: null;
    } {
        return {
            q: this.searchText().trim() || null,
            sort: 'newest' === this.sort() ? null : this.sort(),
            user: this.author().trim() || null,
            page: null,
        };
    }

    private async load(): Promise<void> {
        const sequence = ++this.loadSequence;

        this.loading.set(true);
        this.error.set(null);

        try {
            const result = await this.gistsApi.list({
                filter: {
                    q: this.searchText().trim() || null,
                    user: this.author().trim() || null,
                },
                page: this.page(),
                sort: this.sort(),
            });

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
