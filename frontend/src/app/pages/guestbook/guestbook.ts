import { Component, DestroyRef, OnInit, ViewChild, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { TuiButton, TuiLink, TuiLoader, TuiNotificationDirective } from '@taiga-ui/core';
import { TuiCardLarge } from '@taiga-ui/layout';

import { GuestbookMessageResponse, IpInsightResponse } from '../../api/generated/models';
import { GuestbookApi } from '../../core/api/guestbook-api';
import { describeError } from '../../core/api/problem-details';
import { AppConfigService } from '../../core/app-config';
import { Auth } from '../../core/auth/auth';
import { countryFlagUrl } from '../../core/browser/country-flag';
import { readPage, readPositiveIntQuery } from '../../core/router/page-query';
import { ActionMenu, ActionMenuItem } from '../../shared/action-menu/action-menu';
import { BbcodeEditor } from '../../shared/bbcode-editor/bbcode-editor';
import { Breadcrumb, Breadcrumbs } from '../../shared/breadcrumbs/breadcrumbs';
import { Captcha } from '../../shared/captcha/captcha';
import { CodeHighlightDirective } from '../../shared/code-highlight/code-highlight.directive';
import { ConfirmDialog } from '../../shared/confirm-dialog/confirm-dialog';
import { FormatNumberPipe } from '../../shared/format-number/format-number.pipe';
import { InfoHint } from '../../shared/info-hint/info-hint';
import { IpBadges } from '../../shared/ip-badges/ip-badges';
import { Pagination } from '../../shared/pagination/pagination';
import { RelativeDatePipe } from '../../shared/relative-date/relative-date.pipe';
import { UserAvatar } from '../../shared/user-avatar/user-avatar';

@Component({
    imports: [
        ActionMenu,
        Pagination,
        Breadcrumbs,
        BbcodeEditor,
        Captcha,
        CodeHighlightDirective,
        ConfirmDialog,
        FormatNumberPipe,
        FormsModule,
        InfoHint,
        IpBadges,
        RelativeDatePipe,
        RouterLink,
        TuiButton,
        TuiCardLarge,
        TuiLink,
        TuiLoader,
        TuiNotificationDirective,
        UserAvatar,
    ],
    selector: 'app-guestbook',
    styleUrl: './guestbook.css',
    templateUrl: './guestbook.html',
})
export class Guestbook implements OnInit {
    protected readonly auth = inject(Auth);
    protected readonly appConfig = inject(AppConfigService);
    private readonly guestbookApi = inject(GuestbookApi);
    private readonly route = inject(ActivatedRoute);
    private readonly router = inject(Router);
    private readonly destroyRef = inject(DestroyRef);

    @ViewChild(Captcha) private captcha?: Captcha;
    @ViewChild(BbcodeEditor) private editor?: BbcodeEditor;

    protected readonly breadcrumbs: Breadcrumb[] = [{ label: 'Главная', link: '/' }, { label: 'Гостевая' }];
    protected readonly flagUrl = countryFlagUrl;
    protected readonly items = signal<GuestbookMessageResponse[]>([]);
    protected readonly total = signal(0);
    protected readonly page = signal(1);
    protected readonly perPage = signal(20);
    protected readonly postParam = signal<number | null>(null);
    protected readonly highlightedId = signal<number | null>(null);
    protected readonly loading = signal(false);
    protected readonly error = signal<string | null>(null);
    protected readonly notice = signal<string | null>(null);
    protected readonly sending = signal(false);
    protected readonly message = signal('');
    protected readonly captchaActive = signal(false);
    protected readonly captchaToken = signal('');
    protected readonly bCheck = signal('');
    protected readonly insights = signal<Record<number, IpInsightResponse | null>>({});
    protected readonly loadingInsight = signal<number | null>(null);
    protected readonly editingId = signal<number | null>(null);
    protected readonly editMessage = signal('');
    protected readonly savingEdit = signal(false);
    protected readonly pendingDelete = signal<number | null>(null);
    protected readonly deleting = signal(false);
    protected readonly messageActions: readonly ActionMenuItem[] = [
        { id: 'edit', label: 'Редактировать' },
        { id: 'delete', label: 'Удалить', destructive: true },
    ];

    async ngOnInit(): Promise<void> {
        this.route.queryParamMap.pipe(takeUntilDestroyed(this.destroyRef)).subscribe((params) => {
            this.page.set(readPage(params));
            this.postParam.set(readPositiveIntQuery(params, 'post'));
            void this.load();
        });

        try {
            await this.appConfig.load();
        } catch {
            if (!this.auth.authenticated()) {
                this.error.set('Не удалось загрузить настройки капчи.');
            }
        }
    }

    protected async submit(): Promise<void> {
        const message = this.message().trim();

        if ('' === message) {
            this.error.set('Введите сообщение.');
            return;
        }

        const isAnonymous = !this.auth.authenticated();
        const config = this.appConfig.config();

        if (isAnonymous && config?.captcha?.enabled) {
            if (!this.captchaActive()) {
                this.captchaActive.set(true);
                this.error.set('Подтвердите, что вы не робот.');

                return;
            }

            if ('' === this.captchaToken()) {
                this.error.set('Подтвердите, что вы не робот.');

                return;
            }
        }

        this.sending.set(true);
        this.error.set(null);
        this.notice.set(null);

        try {
            await this.guestbookApi.create({
                message,
                captchaToken: isAnonymous ? this.captchaToken() || null : null,
                bCheck: this.bCheck() || null,
            });

            this.message.set('');
            this.captchaToken.set('');
            this.bCheck.set('');
            this.captcha?.reset();
            this.notice.set('Сообщение добавлено.');

            if (1 === this.page() && null === this.postParam()) {
                await this.load();
            } else {
                await this.router.navigate([], { queryParams: { page: null, post: null }, queryParamsHandling: 'merge' });
            }
        } catch (error) {
            if (isAnonymous && config?.captcha?.enabled) {
                this.captchaToken.set('');
                this.captcha?.reset();
            }

            this.error.set(describeError(error));
        } finally {
            this.sending.set(false);
        }
    }

    protected reply(item: GuestbookMessageResponse): void {
        const author = item.user?.username ?? 'Аноним';
        const text = item.message.replace(/\[\/?quote[^\]]*\]/gi, '').trim();
        const quoted = text.length > 500 ? `${text.slice(0, 500)}…` : text;

        this.message.update((current) => `[quote=${author}]${quoted}[/quote]\n\n${current}`);
        this.editor?.focus();
    }

    protected startEdit(item: GuestbookMessageResponse): void {
        this.error.set(null);
        this.notice.set(null);
        this.editingId.set(item.id);
        this.editMessage.set(item.message);
    }

    protected cancelEdit(): void {
        this.editingId.set(null);
    }

    protected async saveEdit(id: number): Promise<void> {
        const message = this.editMessage().trim();

        if ('' === message) {
            this.error.set('Введите сообщение.');
            return;
        }

        this.savingEdit.set(true);
        this.error.set(null);
        this.notice.set(null);

        try {
            await this.guestbookApi.update(id, { message });
            this.editingId.set(null);
            this.notice.set('Сообщение обновлено.');
            await this.load();
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.savingEdit.set(false);
        }
    }

    protected onMessageAction(item: GuestbookMessageResponse, action: string): void {
        if ('edit' === action) {
            this.startEdit(item);
        } else if ('delete' === action) {
            this.pendingDelete.set(item.id);
        }
    }

    protected onDeleteOpenChange(open: boolean): void {
        if (!open) {
            this.pendingDelete.set(null);
        }
    }

    protected async confirmPendingDelete(): Promise<void> {
        const id = this.pendingDelete();

        if (null !== id) {
            await this.deleteMessage(id);
        }
    }

    protected async deleteMessage(id: number): Promise<void> {
        this.deleting.set(true);
        this.error.set(null);
        this.notice.set(null);

        try {
            await this.guestbookApi.delete(id);
            this.notice.set('Сообщение удалено.');
            await this.load();
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.deleting.set(false);
            this.pendingDelete.set(null);
        }
    }

    protected async goToPage(page: number): Promise<void> {
        await this.router.navigate([], { queryParams: { page: page > 1 ? page : null, post: null }, queryParamsHandling: 'merge' });
    }

    protected onAnonymousHint(id: number, shown: boolean): void {
        if (shown && !(id in this.insights()) && this.loadingInsight() !== id) {
            void this.loadInsight(id);
        }
    }

    protected onCaptchaFailed(): void {
        this.error.set('Не удалось загрузить капчу. Обновите страницу.');
    }

    private async load(): Promise<void> {
        this.loading.set(true);
        this.error.set(null);
        this.editingId.set(null);
        this.pendingDelete.set(null);
        const postId = this.postParam();

        try {
            const result = null === postId ? await this.guestbookApi.list(this.page()) : await this.guestbookApi.list(this.page(), postId);

            this.items.set(result.items);
            this.total.set(result.total);
            this.page.set(result.page);
            this.perPage.set(result.perPage);
            this.highlightedId.set(postId);

            if (null !== postId) {
                setTimeout(() => document.getElementById(`guestbook-message-${postId}`)?.scrollIntoView?.({ block: 'start', behavior: 'smooth' }));
            }
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.loading.set(false);
        }
    }

    private async loadInsight(id: number): Promise<void> {
        this.loadingInsight.set(id);

        try {
            const insight = await this.guestbookApi.insight(id);

            this.insights.update((current) => ({ ...current, [id]: insight }));
        } catch {
            this.insights.update((current) => ({ ...current, [id]: null }));
        } finally {
            if (this.loadingInsight() === id) {
                this.loadingInsight.set(null);
            }
        }
    }
}
