import { DatePipe } from '@angular/common';
import { Component, DestroyRef, OnInit, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { TuiButton, TuiCell, TuiHintDirective, TuiIcon, TuiLoader, TuiNotificationDirective, TuiTitle } from '@taiga-ui/core';

import { NewsListItemResponse } from '../../../api/generated/models';
import { NewsApi } from '../../../core/api/news-api';
import { describeError } from '../../../core/api/problem-details';
import { readPage } from '../../../core/router/page-query';
import { Breadcrumb, Breadcrumbs } from '../../../shared/breadcrumbs/breadcrumbs';
import { Pagination } from '../../../shared/pagination/pagination';

@Component({
    imports: [Breadcrumbs, DatePipe, Pagination, RouterLink, TuiButton, TuiCell, TuiHintDirective, TuiIcon, TuiLoader, TuiNotificationDirective, TuiTitle],
    selector: 'app-admin-news-list',
    styleUrl: './news-list.css',
    templateUrl: './news-list.html',
})
export class AdminNewsList implements OnInit {
    private readonly newsApi = inject(NewsApi);
    private readonly route = inject(ActivatedRoute);
    private readonly destroyRef = inject(DestroyRef);
    protected readonly router = inject(Router);

    protected readonly breadcrumbs: Breadcrumb[] = [{ label: 'Главная', link: '/' }, { label: 'Админка', link: '/admin' }, { label: 'Новости' }];
    protected readonly items = signal<NewsListItemResponse[]>([]);
    protected readonly total = signal(0);
    protected readonly page = signal(1);
    protected readonly perPage = signal(10);
    protected readonly loading = signal(false);
    protected readonly error = signal<string | null>(null);
    protected readonly notice = signal<string | null>(null);
    protected readonly pendingDelete = signal<number | null>(null);

    ngOnInit(): void {
        this.route.queryParamMap.pipe(takeUntilDestroyed(this.destroyRef)).subscribe((params) => {
            this.page.set(readPage(params));
            void this.load();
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
            await this.newsApi.delete(id);
            this.pendingDelete.set(null);
            this.notice.set('Новость удалена.');
            await this.load();
        } catch (error) {
            this.error.set(describeError(error));
        }
    }

    private async load(): Promise<void> {
        this.loading.set(true);
        this.error.set(null);

        try {
            const result = await this.newsApi.list(this.page());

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
