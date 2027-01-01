import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { TuiButton, TuiCell, TuiHintDirective, TuiIcon, TuiLoader, TuiNotificationDirective, TuiTitle } from '@taiga-ui/core';
import { combineLatest } from 'rxjs';

import { ForumTopicSummary } from '../../../api/generated/models';
import { describeError } from '../../../core/api/problem-details';
import { ForumApi } from '../../../core/api/forum-api';
import { Auth } from '../../../core/auth/auth';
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
        TuiButton,
        TuiCell,
        TuiHintDirective,
        TuiIcon,
        TuiLoader,
        TuiNotificationDirective,
        TuiTitle,
    ],
    selector: 'app-forum-topics',
    styleUrl: './topics.css',
    templateUrl: './topics.html',
})
export class ForumTopics implements OnInit {
    private readonly forumApi = inject(ForumApi);
    private readonly route = inject(ActivatedRoute);
    private readonly router = inject(Router);
    private readonly destroyRef = inject(DestroyRef);
    protected readonly auth = inject(Auth);
    protected readonly plural = pluralRu;

    protected readonly forumId = signal(0);
    protected readonly forumName = signal('');
    protected readonly items = signal<ForumTopicSummary[]>([]);
    protected readonly total = signal(0);
    protected readonly page = signal(1);
    protected readonly perPage = signal(10);
    protected readonly loading = signal(false);
    protected readonly error = signal<string | null>(null);
    private loadSequence = 0;
    protected readonly breadcrumbs = computed<Breadcrumb[]>(() => [
        { label: 'Главная', link: '/' },
        { label: 'Форум', link: '/forum' },
        { label: this.forumName() || 'Раздел' },
    ]);

    ngOnInit(): void {
        combineLatest([this.route.paramMap, this.route.queryParamMap])
            .pipe(takeUntilDestroyed(this.destroyRef))
            .subscribe(([params, query]) => {
                const id = Number(params.get('id'));

                this.forumId.set(Number.isInteger(id) && id > 0 ? id : 0);
                this.page.set(readPage(query));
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

        if (this.forumId() <= 0) {
            this.error.set('Раздел не найден.');
            this.items.set([]);
            this.total.set(0);
            this.loading.set(false);
            return;
        }

        this.loading.set(true);
        this.error.set(null);

        try {
            const [forums, topics] = await Promise.all([this.forumApi.forums(), this.forumApi.topics(this.forumId(), this.page())]);

            if (sequence !== this.loadSequence) {
                return;
            }

            const forum = forums.items.find((item) => item.id === this.forumId());

            this.forumName.set(forum?.name ?? 'Раздел');
            this.items.set(topics.items);
            this.total.set(topics.total);
            this.page.set(topics.page);
            this.perPage.set(topics.perPage);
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
