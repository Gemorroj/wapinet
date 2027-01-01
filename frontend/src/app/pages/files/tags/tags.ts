import { Component, DestroyRef, OnInit, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { TuiButton, TuiInput, TuiLink, TuiLoader, TuiNotificationDirective } from '@taiga-ui/core';
import { TuiBadge } from '@taiga-ui/kit/components/badge';
import { TuiChip } from '@taiga-ui/kit/components/chip';

import { TagListItem } from '../../../api/generated/models';
import { describeError } from '../../../core/api/problem-details';
import { TagsApi } from '../../../core/api/tags-api';
import { Breadcrumb, Breadcrumbs } from '../../../shared/breadcrumbs/breadcrumbs';
import { FormatNumberPipe } from '../../../shared/format-number/format-number.pipe';
import { Pagination } from '../../../shared/pagination/pagination';
import { FilesNav } from '../files-nav/files-nav';
import { readPage } from '../../../core/router/page-query';

@Component({
    imports: [
        FilesNav,
        Pagination,
        Breadcrumbs,
        FormatNumberPipe,
        FormsModule,
        RouterLink,
        TuiBadge,
        TuiButton,
        TuiChip,
        TuiInput,
        TuiLink,
        TuiLoader,
        TuiNotificationDirective,
    ],
    selector: 'app-tags',
    styleUrl: './tags.css',
    templateUrl: './tags.html',
})
export class Tags implements OnInit {
    private readonly tagsApi = inject(TagsApi);
    private readonly route = inject(ActivatedRoute);
    private readonly router = inject(Router);
    private readonly destroyRef = inject(DestroyRef);

    protected readonly breadcrumbs: Breadcrumb[] = [{ label: 'Главная', link: '/' }, { label: 'Файлообменник', link: '/files' }, { label: 'Теги' }];
    protected readonly items = signal<TagListItem[]>([]);
    protected readonly total = signal(0);
    protected readonly page = signal(1);
    protected readonly loading = signal(false);
    protected readonly error = signal<string | null>(null);

    protected readonly perPage = 50;

    protected readonly q = signal('');
    private loadSequence = 0;

    ngOnInit(): void {
        this.route.queryParamMap.pipe(takeUntilDestroyed(this.destroyRef)).subscribe((params) => {
            this.q.set(params.get('q') ?? '');
            this.page.set(readPage(params));
            void this.load();
        });
    }

    protected async search(): Promise<void> {
        const q = this.q().trim();

        await this.router.navigate([], {
            relativeTo: this.route,
            queryParams: { q: '' === q ? null : q, page: null },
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
        await this.router.navigate([], { relativeTo: this.route, queryParams: { page }, queryParamsHandling: 'merge' });
    }

    private async load(): Promise<void> {
        const sequence = ++this.loadSequence;

        this.loading.set(true);
        this.error.set(null);

        try {
            const result = await this.tagsApi.list({
                page: this.page(),
                perPage: this.perPage,
                filter: { q: '' === this.q().trim() ? undefined : this.q().trim() },
            });

            if (sequence !== this.loadSequence) {
                return;
            }

            this.items.set(result.items);
            this.total.set(result.total);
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
