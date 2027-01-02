import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { TuiButton, TuiCell, TuiIcon, TuiInput, TuiLink, TuiLoader, TuiNotificationDirective, TuiTextfield, TuiTitle } from '@taiga-ui/core';
import { TuiBadge } from '@taiga-ui/kit/components/badge';
import { TuiChip } from '@taiga-ui/kit/components/chip';

import { ForumResponse, ForumSearchItem } from '../../api/generated/models';
import { ForumApi, ForumPeriod, ForumSearchSort } from '../../core/api/forum-api';
import { describeError } from '../../core/api/problem-details';
import { Auth } from '../../core/auth/auth';
import { readOptionQuery, readPage, readQueryString } from '../../core/router/page-query';
import { Breadcrumb, Breadcrumbs } from '../../shared/breadcrumbs/breadcrumbs';
import { FilterDrawer } from '../../shared/filter-drawer/filter-drawer';
import { createFilterField, createFilterGroup } from '../../shared/filter-drawer/filter-state';
import { FormatNumberPipe } from '../../shared/format-number/format-number.pipe';
import { Pagination } from '../../shared/pagination/pagination';
import { RelativeDatePipe } from '../../shared/relative-date/relative-date.pipe';
import { Select, SelectOption } from '../../shared/select/select';
import { SortMenu, SortOption } from '../../shared/sort-menu/sort-menu';

type FilterKey = 'user' | 'forum' | 'period' | 'q';
type PeriodFilter = 'all' | ForumPeriod;

interface ActiveFilter {
    key: FilterKey;
    label: string;
}

const PERIOD_OPTIONS: readonly SelectOption<PeriodFilter>[] = [
    { value: 'all', label: 'За всё время' },
    { value: 'today', label: 'Сегодня' },
    { value: 'week', label: 'За неделю' },
    { value: 'month', label: 'За месяц' },
    { value: 'year', label: 'За год' },
];

const SORT_VALUES: readonly ForumSearchSort[] = ['relevance', 'newest', 'oldest'];
const SORTS: readonly SortOption<ForumSearchSort>[] = [
    { value: 'relevance', label: 'По релевантности' },
    { value: 'newest', label: 'Сначала новые' },
    { value: 'oldest', label: 'Сначала старые' },
];

interface HighlightPart {
    text: string;
    match: boolean;
}

interface ForumSearchResultView extends ForumSearchItem {
    subjectParts: HighlightPart[];
    snippetParts: HighlightPart[];
}

@Component({
    imports: [
        Breadcrumbs,
        FilterDrawer,
        FormatNumberPipe,
        FormsModule,
        Pagination,
        RelativeDatePipe,
        RouterLink,
        Select,
        SortMenu,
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
    ],
    selector: 'app-forum',
    styleUrl: './forum.css',
    templateUrl: './forum.html',
})
export class Forum implements OnInit {
    private readonly forumApi = inject(ForumApi);
    private readonly route = inject(ActivatedRoute);
    private readonly router = inject(Router);
    private readonly destroyRef = inject(DestroyRef);
    protected readonly auth = inject(Auth);

    private readonly searchField = createFilterField('');
    private readonly userField = createFilterField('');
    private readonly forumField = createFilterField<number | null>(null);
    private readonly periodField = createFilterField<PeriodFilter>('all');
    private readonly filterDraft = createFilterGroup([this.userField, this.forumField, this.periodField]);

    protected readonly breadcrumbs: Breadcrumb[] = [{ label: 'Главная', link: '/' }, { label: 'Форум' }];
    protected readonly sorts = SORTS;
    protected readonly periodOptions = PERIOD_OPTIONS;
    protected readonly sort = signal<ForumSearchSort>('relevance');
    protected readonly forums = signal<ForumResponse[]>([]);
    protected readonly results = signal<ForumSearchItem[]>([]);
    protected readonly total = signal(0);
    protected readonly page = signal(1);
    protected readonly perPage = signal(20);
    protected readonly loading = signal(false);
    protected readonly error = signal<string | null>(null);
    protected readonly q = this.searchField.draft;
    protected readonly query = this.searchField.value;
    protected readonly userFilter = this.userField.value;
    protected readonly userInput = this.userField.draft;
    protected readonly forumFilter = this.forumField.value;
    protected readonly forumInput = this.forumField.draft;
    protected readonly periodFilter = this.periodField.value;
    protected readonly periodInput = this.periodField.draft;
    protected readonly filtersOpen = signal(false);
    protected readonly forumOptions = computed<SelectOption<number | null>[]>(() => [
        { value: null, label: 'Все разделы' },
        ...this.forums().map((forum) => ({ value: forum.id, label: forum.name })),
    ]);
    protected readonly searching = computed(
        () => '' !== this.query() || '' !== this.userFilter().trim() || null !== this.forumFilter() || 'all' !== this.periodFilter(),
    );
    protected readonly activeFilters = computed<ActiveFilter[]>(() => {
        const filters: ActiveFilter[] = [];
        const user = this.userFilter().trim();

        if ('' !== user) {
            filters.push({ key: 'user', label: `Пользователь: ${user}` });
        }

        const forumId = this.forumFilter();

        if (null !== forumId) {
            const forum = this.forums().find((item) => item.id === forumId);
            filters.push({ key: 'forum', label: `Раздел: ${forum?.name ?? `#${forumId}`}` });
        }

        const period = this.periodFilter();

        if ('all' !== period) {
            const label = PERIOD_OPTIONS.find((option) => option.value === period)?.label ?? period;
            filters.push({ key: 'period', label: `Период: ${label.toLowerCase()}` });
        }

        return filters;
    });
    protected readonly activeConditions = computed<ActiveFilter[]>(() => {
        const conditions: ActiveFilter[] = [];
        const q = this.query().trim();

        if ('' !== q) {
            conditions.push({ key: 'q', label: `Поиск: ${q}` });
        }

        return [...conditions, ...this.activeFilters()];
    });
    protected readonly activeFilterCount = computed(() => this.activeFilters().length);
    private loadSequence = 0;
    protected readonly highlightedResults = computed<ForumSearchResultView[]>(() =>
        this.results().map((item) => ({
            ...item,
            subjectParts: this.highlight(item.topicSubject, item.highlightTerms),
            snippetParts: this.highlight(item.snippet, item.highlightTerms),
        })),
    );

    ngOnInit(): void {
        this.route.queryParamMap.pipe(takeUntilDestroyed(this.destroyRef)).subscribe((params) => {
            const q = readQueryString(params, 'q');
            const user = (params.get('user') ?? '').trim();
            const forumParam = params.get('forum');
            const forum = null !== forumParam && /^\d+$/.test(forumParam) ? Number(forumParam) : null;
            const periodParam = params.get('period');
            const period: PeriodFilter =
                periodParam === 'today' || periodParam === 'week' || periodParam === 'month' || periodParam === 'year' ? periodParam : 'all';

            this.searchField.set(q);
            this.userField.set(user);
            this.forumField.set(forum);
            this.periodField.set(period);
            this.sort.set(readOptionQuery(params, 'sort', SORT_VALUES, 'relevance'));
            this.page.set(readPage(params));
            void this.load();
        });
    }

    protected async search(): Promise<void> {
        this.q.set(this.q().trim());
        this.searchField.commit();
        const q = this.query();

        await this.router.navigate([], {
            relativeTo: this.route,
            queryParams: {
                q: '' !== q ? q : null,
                sort: 'relevance' === this.sort() ? null : this.sort(),
                page: null,
            },
            queryParamsHandling: 'merge',
        });
    }

    protected async clearSearch(): Promise<void> {
        const hadQuery = '' !== this.query().trim();
        this.searchField.reset();

        if (!hadQuery) {
            return;
        }

        await this.search();
    }

    protected openFilters(): void {
        this.filterDraft.sync();
        this.filtersOpen.set(true);
    }

    protected selectSort(value: string): void {
        const option = SORTS.find((item) => item.value === value);

        if (!option) {
            return;
        }

        this.sort.set(option.value);
        void this.router.navigate([], {
            relativeTo: this.route,
            queryParams: { sort: 'relevance' === option.value ? null : option.value, page: null },
            queryParamsHandling: 'merge',
        });
    }

    protected async applyFilters(): Promise<void> {
        this.userInput.set(this.userInput().trim());
        this.filterDraft.commit();
        this.filtersOpen.set(false);
        const user = this.userFilter();
        const forum = this.forumFilter();

        await this.router.navigate([], {
            relativeTo: this.route,
            queryParams: {
                user: '' !== user ? user : null,
                forum: null !== forum ? String(forum) : null,
                period: this.periodParam(this.periodFilter()),
                page: null,
            },
            queryParamsHandling: 'merge',
        });
    }

    protected async clearFilters(): Promise<void> {
        this.filterDraft.reset();
        this.filtersOpen.set(false);

        await this.router.navigate([], {
            relativeTo: this.route,
            queryParams: { user: null, forum: null, period: null, page: null },
            queryParamsHandling: 'merge',
        });
    }

    protected async resetAll(): Promise<void> {
        this.searchField.reset();
        this.filterDraft.reset();
        this.filtersOpen.set(false);

        await this.router.navigate([], {
            relativeTo: this.route,
            queryParams: { q: null, user: null, forum: null, period: null, page: null },
            queryParamsHandling: 'merge',
        });
    }

    protected async removeFilter(key: FilterKey): Promise<void> {
        if ('q' === key) {
            await this.clearSearch();
            return;
        }

        if ('user' === key) {
            this.userField.reset();
        } else if ('forum' === key) {
            this.forumField.reset();
        } else {
            this.periodField.reset();
        }

        await this.router.navigate([], {
            relativeTo: this.route,
            queryParams: { [key]: null, page: null },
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

    private async load(): Promise<void> {
        const sequence = ++this.loadSequence;

        this.loading.set(true);
        this.error.set(null);

        try {
            if (0 === this.forums().length) {
                const forums = await this.forumApi.forums();

                if (sequence !== this.loadSequence) {
                    return;
                }

                this.forums.set(forums.items);
            }

            if (this.searching()) {
                const result = await this.forumApi.search(
                    this.query(),
                    this.page(),
                    this.sort(),
                    this.userFilter().trim() || null,
                    this.forumFilter(),
                    this.periodParam(this.periodFilter()),
                );

                if (sequence !== this.loadSequence) {
                    return;
                }

                this.results.set(result.items);
                this.total.set(result.total);
                this.page.set(result.page);
                this.perPage.set(result.perPage);
            } else {
                if (sequence !== this.loadSequence) {
                    return;
                }

                this.results.set([]);
                this.total.set(0);
            }
        } catch (error) {
            if (sequence !== this.loadSequence) {
                return;
            }

            this.results.set([]);
            this.total.set(0);
            this.error.set(describeError(error));
        } finally {
            if (sequence === this.loadSequence) {
                this.loading.set(false);
            }
        }
    }

    private periodParam(period: PeriodFilter): ForumPeriod | null {
        return 'all' === period ? null : period;
    }

    private highlight(text: string, sourceTerms: readonly string[]): HighlightPart[] {
        const unique = new Map<string, string>();

        for (const rawTerm of sourceTerms) {
            const term = rawTerm.trim();

            if ('' !== term) {
                unique.set(term.toLocaleLowerCase('ru-RU'), term);
            }
        }

        const terms = [...unique.values()].sort((left, right) => right.length - left.length);

        if (0 === terms.length) {
            return [{ text, match: false }];
        }

        const pattern = terms.map((term) => `(?<![\\p{L}\\p{N}_])${term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}(?![\\p{L}\\p{N}_])`).join('|');
        const matches = Array.from(text.matchAll(new RegExp(pattern, 'giu')));
        const parts: HighlightPart[] = [];
        let offset = 0;

        for (const match of matches) {
            const index = match.index ?? 0;

            if (index > offset) {
                parts.push({ text: text.slice(offset, index), match: false });
            }

            parts.push({ text: match[0], match: true });
            offset = index + match[0].length;
        }

        if (offset < text.length) {
            parts.push({ text: text.slice(offset), match: false });
        }

        return parts;
    }
}
