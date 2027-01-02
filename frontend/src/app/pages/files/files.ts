import { DatePipe } from '@angular/common';
import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, ParamMap, Router, RouterLink } from '@angular/router';
import {
    TuiButton,
    TuiCell,
    TuiDropdown,
    TuiIcon,
    TuiInput,
    TuiLink,
    TuiLoader,
    TuiNotificationDirective,
    TuiTitle,
    tuiItemsHandlersProvider,
} from '@taiga-ui/core';
import { TuiAvatar } from '@taiga-ui/kit/components/avatar';
import { TuiBadge } from '@taiga-ui/kit/components/badge';
import { TuiChip } from '@taiga-ui/kit/components/chip';
import { TuiComboBox } from '@taiga-ui/kit/components/combo-box';
import { TuiDataListWrapper } from '@taiga-ui/kit/components/data-list-wrapper';
import { TuiChevron } from '@taiga-ui/kit/directives/chevron';

import { Auth } from '../../core/auth/auth';
import { FileListItem } from '../../api/generated/models';
import { FILE_CATEGORIES, FileCategoryKey } from '../../core/browser/file-category';
import { fileIcon } from '../../core/browser/file-icon';
import { FilesApi } from '../../core/api/files-api';
import { formatBytes } from '../../core/format/format-bytes';
import { formatDuration } from '../../core/format/format-duration';
import { describeError } from '../../core/api/problem-details';
import { readPage } from '../../core/router/page-query';
import { TagsApi } from '../../core/api/tags-api';
import { Breadcrumb, Breadcrumbs } from '../../shared/breadcrumbs/breadcrumbs';
import { FilterDrawer } from '../../shared/filter-drawer/filter-drawer';
import { createFilterField, createFilterGroup } from '../../shared/filter-drawer/filter-state';
import { FormatNumberPipe } from '../../shared/format-number/format-number.pipe';
import { Pagination } from '../../shared/pagination/pagination';
import { Select } from '../../shared/select/select';
import { SortMenu, SortOption } from '../../shared/sort-menu/sort-menu';
import { FilesNav } from './files-nav/files-nav';

type Category = FileCategoryKey;
type DateFilter = 'all' | 'today' | 'yesterday';
type Sort = 'newest' | 'oldest' | 'name' | 'views' | 'relevance';
type FilterKey = 'category' | 'date' | 'tag' | 'user' | 'mine' | 'hidden' | 'q';

interface ActiveFilter {
    key: FilterKey;
    label: string;
}

interface FilterOption {
    value: string | null;
    label: string;
}

interface CategoryOption extends FilterOption {
    value: Category | null;
}

const CATEGORIES: CategoryOption[] = [
    { value: null, label: 'Все' },
    ...FILE_CATEGORIES.map((category): CategoryOption => ({ value: category.key, label: category.label })),
];

const DATES: Array<{ value: DateFilter; label: string }> = [
    { value: 'all', label: 'За всё время' },
    { value: 'today', label: 'Сегодня' },
    { value: 'yesterday', label: 'Вчера' },
];

const SORTS: SortOption<Sort>[] = [
    { value: 'newest', label: 'Сначала новые' },
    { value: 'oldest', label: 'Сначала старые' },
    { value: 'name', label: 'По имени' },
    { value: 'views', label: 'По просмотрам' },
    { value: 'relevance', label: 'По релевантности' },
];

@Component({
    imports: [
        FilesNav,
        SortMenu,
        FilterDrawer,
        Pagination,
        Breadcrumbs,
        DatePipe,
        FormatNumberPipe,
        FormsModule,
        RouterLink,
        Select,
        TuiAvatar,
        TuiBadge,
        TuiButton,
        TuiCell,
        TuiChevron,
        TuiChip,
        TuiComboBox,
        TuiDataListWrapper,
        TuiDropdown,
        TuiIcon,
        TuiInput,
        TuiLink,
        TuiLoader,
        TuiNotificationDirective,
        TuiTitle,
    ],
    providers: [
        tuiItemsHandlersProvider<FilterOption | string>({
            stringify: signal((item) => (typeof item === 'string' ? item : item.label)),
            identityMatcher: signal((first, second) =>
                typeof first === 'string' || typeof second === 'string' ? first === second : first.value === second.value,
            ),
        }),
    ],
    selector: 'app-files',
    styleUrl: './files.css',
    templateUrl: './files.html',
})
export class Files implements OnInit {
    private readonly auth = inject(Auth);
    private readonly filesApi = inject(FilesApi);
    private readonly tagsApi = inject(TagsApi);
    private readonly router = inject(Router);
    private readonly route = inject(ActivatedRoute);
    private readonly destroyRef = inject(DestroyRef);

    private readonly searchField = createFilterField('');
    private readonly categoryField = createFilterField<Category | null>(null);
    private readonly dateField = createFilterField<DateFilter>('all');
    private readonly tagField = createFilterField('');
    private readonly userField = createFilterField('');
    private readonly mineField = createFilterField(false);
    private readonly hiddenField = createFilterField(false);
    private readonly filterDraft = createFilterGroup([this.categoryField, this.dateField, this.tagField, this.userField, this.mineField, this.hiddenField]);

    protected readonly breadcrumbs: Breadcrumb[] = [{ label: 'Главная', link: '/' }, { label: 'Файлообменник' }];
    protected readonly categories = CATEGORIES;
    protected readonly dates = DATES;
    protected readonly sorts = SORTS;
    protected readonly q = this.searchField.value;
    protected readonly searchInput = this.searchField.draft;
    protected readonly category = this.categoryField.value;
    protected readonly draftCategory = this.categoryField.draft;
    protected readonly date = this.dateField.value;
    protected readonly draftDate = this.dateField.draft;
    protected readonly tag = this.tagField.value;
    protected readonly draftTag = this.tagField.draft;
    protected readonly user = this.userField.value;
    protected readonly draftUser = this.userField.draft;
    protected readonly mine = this.mineField.value;
    protected readonly draftMine = this.mineField.draft;
    protected readonly hiddenFilter = this.hiddenField.value;
    protected readonly draftHidden = this.hiddenField.draft;
    protected readonly sort = signal<Sort>('newest');
    protected readonly categoryOption = computed(() => CATEGORIES.find((item) => item.value === this.category()) ?? CATEGORIES[0]);
    protected readonly dateOption = computed(() => DATES.find((item) => item.value === this.date()) ?? DATES[0]);

    protected readonly items = signal<FileListItem[]>([]);
    protected readonly total = signal(0);
    protected readonly page = signal(1);
    protected readonly loading = signal(false);
    protected readonly error = signal<string | null>(null);
    protected readonly notice = signal<string | null>(null);
    protected readonly hiddenCount = signal<number | null>(null);

    protected readonly perPage = 20;
    protected readonly isAdmin = this.auth.isAdmin;

    protected readonly filtersOpen = signal(false);
    protected readonly tagSuggestions = signal<string[]>([]);

    private tagTimer: ReturnType<typeof setTimeout> | null = null;
    private tagRequest = 0;
    private loadSequence = 0;
    private hiddenCountSequence = 0;

    ngOnInit(): void {
        this.destroyRef.onDestroy(() => this.invalidateTagRequests());

        this.route.queryParamMap.pipe(takeUntilDestroyed(this.destroyRef)).subscribe((params) => {
            this.readQueryParams(params);
            void this.load();
        });
    }

    protected async search(): Promise<void> {
        this.searchInput.set(this.searchInput().trim());
        this.searchField.commit();
        await this.navigateWithFilters();
    }

    protected async clearSearch(): Promise<void> {
        const hadQuery = '' !== this.q().trim();
        this.searchField.reset();

        if (!hadQuery) {
            return;
        }

        await this.navigateWithFilters();
    }

    protected openFilters(): void {
        this.filterDraft.sync();
        this.filtersOpen.set(true);
    }

    protected readonly activeFilters = computed<ActiveFilter[]>(() => {
        const filters: ActiveFilter[] = [];

        if (null !== this.category()) {
            filters.push({ key: 'category', label: this.categoryOption().label });
        }
        if ('all' !== this.date()) {
            filters.push({ key: 'date', label: this.dateOption().label });
        }
        if ('' !== this.tag().trim()) {
            filters.push({ key: 'tag', label: `#${this.tag().trim()}` });
        }
        if ('' !== this.user().trim()) {
            filters.push({ key: 'user', label: `Автор: ${this.user().trim()}` });
        }
        if (this.mine()) {
            filters.push({ key: 'mine', label: 'Мои файлы' });
        }
        if (this.hiddenFilter()) {
            filters.push({ key: 'hidden', label: 'Скрытые' });
        }

        return filters;
    });
    protected readonly activeConditions = computed<ActiveFilter[]>(() => {
        const conditions: ActiveFilter[] = [];
        const q = this.q().trim();

        if ('' !== q) {
            conditions.push({ key: 'q', label: `Поиск: ${q}` });
        }

        return [...conditions, ...this.activeFilters()];
    });
    protected readonly activeFilterCount = computed(() => this.activeFilters().length);
    protected readonly hasActiveFilters = computed(() => this.activeConditions().length > 0);

    protected async removeFilter(key: FilterKey): Promise<void> {
        if ('q' === key) {
            await this.clearSearch();
            return;
        }

        switch (key) {
            case 'category':
                this.category.set(null);
                break;
            case 'date':
                this.date.set('all');
                break;
            case 'tag':
                this.tag.set('');
                break;
            case 'user':
                this.user.set('');
                break;
            case 'mine':
                this.mine.set(false);
                break;
            case 'hidden':
                this.hiddenFilter.set(false);
                break;
        }

        await this.navigateWithFilters();
    }

    protected async applyFilters(): Promise<void> {
        this.draftTag.set(this.draftTag().trim());
        this.draftUser.set(this.draftUser().trim());
        this.filterDraft.commit();
        this.filtersOpen.set(false);
        await this.navigateWithFilters();
    }

    protected async clearFilters(): Promise<void> {
        this.filterDraft.reset();
        this.resetTagSuggestions();
        this.filtersOpen.set(false);
        await this.navigateWithFilters();
    }

    protected async resetAll(): Promise<void> {
        this.searchField.reset();
        this.filterDraft.reset();
        this.resetTagSuggestions();
        this.filtersOpen.set(false);
        await this.navigateWithFilters();
    }

    protected selectSort(value: string): void {
        const option = SORTS.find((item) => item.value === value);

        if (!option) {
            return;
        }

        this.sort.set(option.value);
        void this.navigateWithFilters();
    }

    protected onTagInput(event: Event): void {
        const query = (event.target as HTMLInputElement).value.trim();

        this.clearTagTimer();

        this.tagTimer = setTimeout(() => void this.loadTagSuggestions(query), 250);
    }

    protected onTagFocus(): void {
        if (0 === this.tagSuggestions().length) {
            void this.loadTagSuggestions('');
        }
    }

    protected onTagChange(value: string | null): void {
        this.draftTag.set(value ?? '');
    }

    private async loadTagSuggestions(query: string): Promise<void> {
        const request = ++this.tagRequest;

        try {
            const result = await this.tagsApi.list({
                filter: '' === query ? {} : { q: query },
                page: 1,
                perPage: 10,
            });

            if (request === this.tagRequest) {
                this.tagSuggestions.set(result.items.map((tag) => tag.name));
            }
        } catch {
            if (request === this.tagRequest) {
                this.tagSuggestions.set([]);
            }
        }
    }

    private clearTagTimer(): void {
        if (null !== this.tagTimer) {
            clearTimeout(this.tagTimer);
            this.tagTimer = null;
        }
    }

    private invalidateTagRequests(): void {
        this.clearTagTimer();
        ++this.tagRequest;
    }

    private resetTagSuggestions(): void {
        this.invalidateTagRequests();
        this.tagSuggestions.set([]);
    }

    protected async toggleMine(): Promise<void> {
        if (!this.auth.authenticated()) {
            await this.router.navigate(['/login'], { queryParams: { returnUrl: '/files' } });
            return;
        }

        this.draftMine.update((mine) => !mine);
    }

    protected toggleHidden(): void {
        if (!this.isAdmin()) {
            return;
        }

        this.draftHidden.update((hidden) => !hidden);
    }

    protected async goToPage(page: number): Promise<void> {
        await this.router.navigate([], {
            relativeTo: this.route,
            queryParams: { page },
            queryParamsHandling: 'merge',
        });
    }

    protected async loadHiddenCount(): Promise<void> {
        if (!this.isAdmin()) {
            return;
        }

        const sequence = ++this.hiddenCountSequence;

        try {
            const result = await this.filesApi.list({ page: 1, perPage: 1, filter: { hidden: true } });

            if (sequence === this.hiddenCountSequence) {
                this.hiddenCount.set(result.total);
            }
        } catch {
            if (sequence === this.hiddenCountSequence) {
                this.hiddenCount.set(null);
            }
        }
    }

    protected size(bytes: number): string {
        return formatBytes(bytes);
    }

    protected icon(file: FileListItem): string {
        return fileIcon(file.category, file.mimeType, file.name);
    }

    protected duration(seconds: unknown): string {
        return formatDuration(Number(seconds));
    }

    protected metaNumber(file: FileListItem, key: string): number | null {
        const meta = file.meta;

        if (!meta || Array.isArray(meta)) {
            return null;
        }

        const value = meta[key];

        return typeof value === 'number' ? value : null;
    }

    private readQueryParams(params: ParamMap): void {
        this.searchField.set(params.get('q') ?? '');
        this.page.set(readPage(params));

        const category = params.get('category');
        this.category.set(category !== null && CATEGORIES.some((item) => item.value === category) ? (category as Category) : null);

        const date = params.get('date');
        this.date.set(date === 'today' || date === 'yesterday' ? date : 'all');
        this.tag.set(params.get('tag') ?? '');
        this.user.set(params.get('user') ?? '');
        this.hiddenFilter.set(this.route.snapshot.data['hidden'] === true || params.get('hidden') === '1');

        const sort = params.get('sort');
        this.sort.set(sort !== null && SORTS.some((item) => item.value === sort) ? (sort as Sort) : 'newest');
        this.mine.set(params.get('mine') === '1');
        this.notice.set(params.get('uploaded') === '1' ? 'Файл загружен. Он появится в публичном списке после проверки администратором.' : null);
        this.filterDraft.sync();
    }

    /**
     * Filter changes go through the URL so the page can be shared and the
     * browser history works exactly like on other list pages.
     */
    private filterQueryParams(): Record<string, string | null> {
        return {
            q: this.q().trim() || null,
            category: this.category(),
            date: 'all' === this.date() ? null : this.date(),
            sort: 'newest' === this.sort() ? null : this.sort(),
            tag: this.tag().trim() || null,
            user: this.user().trim() || null,
            mine: this.mine() ? '1' : null,
            hidden: this.hiddenFilter() ? '1' : null,
            uploaded: null,
            page: null,
        };
    }

    private async navigateWithFilters(): Promise<void> {
        const queryParams = this.filterQueryParams();

        if (true === this.route.snapshot.data['hidden'] && !this.hiddenFilter()) {
            await this.router.navigate(['/files'], { queryParams });
            return;
        }

        await this.router.navigate([], {
            relativeTo: this.route,
            queryParams,
            queryParamsHandling: 'merge',
        });
    }

    private async load(): Promise<void> {
        const sequence = ++this.loadSequence;

        this.loading.set(true);
        this.error.set(null);

        try {
            const result = await this.filesApi.list({
                page: this.page(),
                perPage: this.perPage,
                sort: this.sort(),
                filter: {
                    q: this.q() === '' ? undefined : this.q(),
                    category: this.category() ?? undefined,
                    date: this.date(),
                    tag: this.tag().trim() === '' ? undefined : this.tag().trim(),
                    user: this.user().trim() === '' ? undefined : this.user().trim(),
                    hidden: this.hiddenFilter() ? true : undefined,
                    mine: this.mine(),
                },
            });

            if (sequence !== this.loadSequence) {
                return;
            }

            this.items.set(result.items);
            this.total.set(result.total);

            if (this.isAdmin() && !this.hiddenFilter()) {
                void this.loadHiddenCount();
            }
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
