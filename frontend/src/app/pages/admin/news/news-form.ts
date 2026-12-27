import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { TuiButton, TuiInput, TuiLoader, TuiNotificationDirective, TuiTextfield } from '@taiga-ui/core';
import { TuiCardLarge } from '@taiga-ui/layout';

import { NewsApi } from '../../../core/api/news-api';
import { describeError } from '../../../core/api/problem-details';
import { readAdminReturnUrl } from '../../../core/router/page-query';
import { Breadcrumb, Breadcrumbs } from '../../../shared/breadcrumbs/breadcrumbs';
import { BbcodeEditor } from '../../../shared/bbcode-editor/bbcode-editor';

@Component({
    imports: [BbcodeEditor, Breadcrumbs, FormsModule, RouterLink, TuiButton, TuiCardLarge, TuiInput, TuiLoader, TuiNotificationDirective, TuiTextfield],
    selector: 'app-admin-news-form',
    templateUrl: './news-form.html',
})
export class AdminNewsForm implements OnInit {
    private readonly newsApi = inject(NewsApi);
    private readonly route = inject(ActivatedRoute);
    private readonly router = inject(Router);

    protected readonly newsId = signal<number | null>(null);
    protected readonly editing = computed(() => null !== this.newsId());
    protected readonly subject = signal('');
    protected readonly body = signal('');
    protected readonly loading = signal(false);
    protected readonly loaded = signal(false);
    protected readonly saving = signal(false);
    protected readonly error = signal<string | null>(null);
    protected readonly returnUrl = signal('/admin/news');
    protected readonly breadcrumbs = computed<Breadcrumb[]>(() => [
        { label: 'Главная', link: '/' },
        { label: 'Админка', link: '/admin' },
        { label: 'Новости', link: this.returnUrl() },
        { label: this.editing() ? 'Редактирование' : 'Добавление' },
    ]);

    async ngOnInit(): Promise<void> {
        this.returnUrl.set(readAdminReturnUrl(this.route.snapshot.queryParamMap, '/admin/news'));
        const idParam = this.route.snapshot.paramMap.get('id');

        if (null === idParam) {
            this.loaded.set(true);
            return;
        }

        const id = Number(idParam);

        if (!Number.isInteger(id) || id <= 0) {
            this.error.set('Новость не найдена.');
            return;
        }

        this.newsId.set(id);
        this.loading.set(true);

        try {
            const news = await this.newsApi.show(id);

            this.subject.set(news.subject);
            this.body.set(news.body);
            this.loaded.set(true);
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.loading.set(false);
        }
    }

    protected async save(): Promise<void> {
        if (!this.loaded()) {
            return;
        }

        const subject = this.subject().trim();
        const body = this.body().trim();

        if ('' === subject) {
            this.error.set('Укажите заголовок.');
            return;
        }

        if ('' === body) {
            this.error.set('Введите текст.');
            return;
        }

        const id = this.newsId();

        this.saving.set(true);
        this.error.set(null);

        try {
            if (null === id) {
                await this.newsApi.create({ subject, body });
            } else {
                await this.newsApi.update(id, { subject, body });
            }

            await this.router.navigateByUrl(this.returnUrl());
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.saving.set(false);
        }
    }
}
