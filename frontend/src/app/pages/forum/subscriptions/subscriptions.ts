import { Component, DestroyRef, OnInit, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { TuiCell, TuiHintDirective, TuiIcon, TuiLoader, TuiNotificationDirective, TuiTitle } from '@taiga-ui/core';
import { TuiBadge } from '@taiga-ui/kit/components/badge';

import { ForumTopicSummary } from '../../../api/generated/models';
import { describeError } from '../../../core/api/problem-details';
import { ForumApi } from '../../../core/api/forum-api';
import { pluralRu } from '../../../core/format/plural';
import { readPage } from '../../../core/router/page-query';
import { Breadcrumb, Breadcrumbs } from '../../../shared/breadcrumbs/breadcrumbs';
import { FormatNumberPipe } from '../../../shared/format-number/format-number.pipe';
import { Pagination } from '../../../shared/pagination/pagination';
import { RelativeDatePipe } from '../../../shared/relative-date/relative-date.pipe';

@Component({
    imports: [
        Breadcrumbs,
        FormatNumberPipe,
        Pagination,
        RelativeDatePipe,
        RouterLink,
        TuiBadge,
        TuiCell,
        TuiHintDirective,
        TuiIcon,
        TuiLoader,
        TuiNotificationDirective,
        TuiTitle,
    ],
    selector: 'app-forum-subscriptions',
    styleUrl: './subscriptions.css',
    templateUrl: './subscriptions.html',
})
export class ForumSubscriptions implements OnInit {
    private readonly forumApi = inject(ForumApi);
    private readonly route = inject(ActivatedRoute);
    private readonly router = inject(Router);
    private readonly destroyRef = inject(DestroyRef);
    protected readonly plural = pluralRu;

    protected readonly breadcrumbs: Breadcrumb[] = [{ label: 'Главная', link: '/' }, { label: 'Форум', link: '/forum' }, { label: 'Избранное' }];
    protected readonly items = signal<ForumTopicSummary[]>([]);
    protected readonly total = signal(0);
    protected readonly page = signal(1);
    protected readonly perPage = signal(10);
    protected readonly loading = signal(false);
    protected readonly error = signal<string | null>(null);
    private loadSequence = 0;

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

    private async load(): Promise<void> {
        const sequence = ++this.loadSequence;

        this.loading.set(true);
        this.error.set(null);

        try {
            const data = await this.forumApi.subscriptions(this.page());

            if (sequence !== this.loadSequence) {
                return;
            }

            this.items.set(data.items);
            this.total.set(data.total);
            this.page.set(data.page);
            this.perPage.set(data.perPage);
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
