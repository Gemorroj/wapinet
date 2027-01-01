import { Component, DestroyRef, ElementRef, OnDestroy, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { TuiButton, TuiDialog, TuiHintDirective, TuiIcon, TuiLoader, TuiNotificationDirective } from '@taiga-ui/core';
import { TuiCardLarge } from '@taiga-ui/layout';
import { combineLatest } from 'rxjs';

import { ForumAttachmentResponse, ForumPostResponse, ForumResponse, ForumTopicSummary } from '../../../api/generated/models';
import { describeError } from '../../../core/api/problem-details';
import { FORUM_MAX_ATTACHMENTS, ForumApi } from '../../../core/api/forum-api';
import { NotificationsStore } from '../../../core/api/notifications-store';
import { Auth } from '../../../core/auth/auth';
import { pluralRu } from '../../../core/format/plural';
import { readPage, readPositiveIntQuery } from '../../../core/router/page-query';
import { ActionMenu, ActionMenuItem } from '../../../shared/action-menu/action-menu';
import { BbcodeEditor } from '../../../shared/bbcode-editor/bbcode-editor';
import { Breadcrumb, Breadcrumbs } from '../../../shared/breadcrumbs/breadcrumbs';
import { CodeHighlightDirective } from '../../../shared/code-highlight/code-highlight.directive';
import { ConfirmDialog } from '../../../shared/confirm-dialog/confirm-dialog';
import { FileSource } from '../../../shared/file-source/file-source';
import { FormatNumberPipe } from '../../../shared/format-number/format-number.pipe';
import { ImageLightbox, ImageLightboxItem } from '../../../shared/image-lightbox/image-lightbox';
import { Pagination } from '../../../shared/pagination/pagination';
import { RelativeDatePipe } from '../../../shared/relative-date/relative-date.pipe';
import { Select, SelectOption } from '../../../shared/select/select';
import { UserAvatar } from '../../../shared/user-avatar/user-avatar';

@Component({
    imports: [
        ActionMenu,
        BbcodeEditor,
        Breadcrumbs,
        CodeHighlightDirective,
        ConfirmDialog,
        FileSource,
        FormatNumberPipe,
        FormsModule,
        ImageLightbox,
        Pagination,
        RelativeDatePipe,
        RouterLink,
        Select,
        TuiButton,
        TuiCardLarge,
        TuiDialog,
        TuiHintDirective,
        TuiIcon,
        TuiLoader,
        TuiNotificationDirective,
        UserAvatar,
    ],
    selector: 'app-forum-topic',
    styleUrl: './topic.css',
    templateUrl: './topic.html',
})
export class ForumTopicPage implements OnInit, OnDestroy {
    private readonly forumApi = inject(ForumApi);
    private readonly notifications = inject(NotificationsStore);
    private readonly route = inject(ActivatedRoute);
    private readonly router = inject(Router);
    private readonly destroyRef = inject(DestroyRef);
    private readonly host = inject<ElementRef<HTMLElement>>(ElementRef);
    protected readonly auth = inject(Auth);
    protected readonly plural = pluralRu;

    protected readonly topicId = signal(0);
    protected readonly topic = signal<ForumTopicSummary | null>(null);
    protected readonly subscribed = signal(false);
    protected readonly subscribing = signal(false);
    protected readonly posts = signal<ForumPostResponse[]>([]);
    protected readonly total = signal(0);
    protected readonly page = signal(1);
    protected readonly perPage = signal(20);
    protected readonly postParam = signal<number | null>(null);
    protected readonly highlightedPostId = signal<number | null>(null);
    protected readonly loading = signal(false);
    protected readonly error = signal<string | null>(null);
    protected readonly notice = signal<string | null>(null);
    protected readonly editingId = signal<number | null>(null);
    protected readonly editMessage = signal('');
    protected readonly editFiles = signal<File[]>([]);
    protected readonly editUrl = signal('');
    protected readonly savingEdit = signal(false);
    protected readonly pendingDelete = signal<number | null>(null);
    protected readonly deletingPost = signal(false);
    protected readonly replyMessage = signal('');
    protected readonly replyFiles = signal<File[]>([]);
    protected readonly replyUrl = signal('');
    protected readonly sending = signal(false);
    protected readonly forums = signal<ForumResponse[]>([]);
    protected readonly forumOptions = computed<SelectOption<string>[]>(() => this.forums().map((forum) => ({ value: String(forum.id), label: forum.name })));
    protected readonly moveForumId = signal('');
    protected readonly moveOpen = signal(false);
    protected readonly moderating = signal(false);
    protected readonly confirmDeleteTopic = signal(false);
    protected readonly lightboxImages = signal<readonly ImageLightboxItem[]>([]);
    protected readonly lightboxIndex = signal<number | null>(null);
    protected readonly deleteDialogMessage = computed(() => {
        const id = this.pendingDelete();

        if (null !== id && this.isFirstPost(id) && 0 === (this.topic()?.replies ?? 0)) {
            return 'Тема и все сообщения в ней будут удалены.';
        }

        return 'Сообщение будет удалено.';
    });
    private pendingError: string | null = null;
    private loadSequence = 0;
    private scrollTimer: ReturnType<typeof setTimeout> | null = null;
    protected readonly topicActions = computed<readonly ActionMenuItem[]>(() => {
        const topic = this.topic();

        if (null === topic) {
            return [];
        }

        return [
            { id: 'closed', label: topic.closed ? 'Открыть тему' : 'Закрыть тему' },
            { id: 'sticky', label: topic.sticky ? 'Открепить тему' : 'Закрепить тему' },
            { id: 'move', label: 'Переместить…' },
            { id: 'delete', label: 'Удалить тему', destructive: true },
        ];
    });
    protected readonly breadcrumbs = computed<Breadcrumb[]>(() => {
        const topic = this.topic();
        const items: Breadcrumb[] = [
            { label: 'Главная', link: '/' },
            { label: 'Форум', link: '/forum' },
        ];

        if (null !== topic) {
            items.push({ label: topic.forumName, link: `/forum/forum/${topic.forumId}` }, { label: topic.subject });
        }

        return items;
    });

    ngOnInit(): void {
        combineLatest([this.route.paramMap, this.route.queryParamMap])
            .pipe(takeUntilDestroyed(this.destroyRef))
            .subscribe(([params, query]) => {
                const id = Number(params.get('id'));

                this.topicId.set(Number.isInteger(id) && id > 0 ? id : 0);
                this.page.set(readPage(query));
                this.postParam.set(readPositiveIntQuery(query, 'post'));
                this.editingId.set(null);
                this.editFiles.set([]);
                this.editUrl.set('');
                this.pendingDelete.set(null);
                this.lightboxIndex.set(null);
                void this.load();

                if (this.auth.isAdmin()) {
                    void this.loadForums();
                }
            });
    }

    ngOnDestroy(): void {
        if (null !== this.scrollTimer) {
            clearTimeout(this.scrollTimer);
        }
    }

    protected async goToPage(page: number): Promise<void> {
        await this.router.navigate([], {
            relativeTo: this.route,
            queryParams: { page: page > 1 ? page : null, post: null },
            queryParamsHandling: 'merge',
        });
    }

    protected openImage(event: MouseEvent): void {
        if (0 !== event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const target = event.target instanceof Element ? event.target.closest('img.bb') : null;

        if (!(target instanceof HTMLImageElement)) {
            return;
        }

        const images = Array.from(this.host.nativeElement.querySelectorAll<HTMLImageElement>('.forum-topic__text img.bb'));
        const index = images.indexOf(target);

        if (index < 0) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        this.lightboxImages.set(images.map((image) => this.lightboxItem(image)));
        this.lightboxIndex.set(index);
    }

    protected closeLightbox(): void {
        this.lightboxIndex.set(null);
    }

    protected postActions(post: ForumPostResponse): readonly ActionMenuItem[] {
        const items: ActionMenuItem[] = [];

        if (post.canEdit) {
            items.push({ id: 'edit', label: 'Редактировать' });
        }

        if (post.canDelete && !(this.isFirstPost(post.id) && (this.topic()?.replies ?? 0) > 0)) {
            items.push({ id: 'delete', label: 'Удалить', destructive: true });
        }

        return items;
    }

    protected onTopicAction(action: string): void {
        switch (action) {
            case 'closed':
                void this.toggleClosed();
                break;
            case 'sticky':
                void this.toggleSticky();
                break;
            case 'move':
                this.moveForumId.set(String(this.topic()?.forumId ?? ''));
                this.moveOpen.set(true);
                break;
            case 'delete':
                this.confirmDeleteTopic.set(true);
                break;
        }
    }

    protected onPostAction(post: ForumPostResponse, action: string): void {
        if ('edit' === action) {
            this.startEdit(post);
        } else if ('delete' === action) {
            this.pendingDelete.set(post.id);
        }
    }

    protected startEdit(post: ForumPostResponse): void {
        this.error.set(null);
        this.notice.set(null);
        this.editingId.set(post.id);
        this.editMessage.set(post.message);
        this.editFiles.set([]);
        this.editUrl.set('');
    }

    protected cancelEdit(): void {
        this.editingId.set(null);
        this.editFiles.set([]);
        this.editUrl.set('');
    }

    protected async saveEdit(id: number): Promise<void> {
        const message = this.editMessage().trim();

        if ('' === message) {
            this.error.set('Введите сообщение.');
            return;
        }

        const existingAttachments = this.posts().find((post) => post.id === id)?.attachments.length ?? 0;
        const newAttachments = this.editFiles().length + ('' !== this.editUrl().trim() ? 1 : 0);

        if (existingAttachments + newAttachments > FORUM_MAX_ATTACHMENTS) {
            this.error.set(`К сообщению можно прикрепить не более ${FORUM_MAX_ATTACHMENTS} файлов.`);
            return;
        }

        this.savingEdit.set(true);
        this.error.set(null);
        this.notice.set(null);

        try {
            await this.forumApi.updatePost(id, { message });
        } catch (error) {
            this.error.set(describeError(error));
            this.savingEdit.set(false);

            return;
        }

        try {
            await this.uploadAttachments(id, this.editFiles(), this.editUrl().trim());
            this.editingId.set(null);
            this.editFiles.set([]);
            this.editUrl.set('');
            await this.load();
            this.notice.set('Сообщение обновлено.');
        } catch (error) {
            this.editingId.set(null);
            this.editFiles.set([]);
            this.editUrl.set('');
            this.pendingError = `Сообщение сохранено, но вложения не загружены: ${describeError(error)}`;
            await this.load();
        } finally {
            this.savingEdit.set(false);
        }
    }

    protected async deletePost(id: number): Promise<void> {
        const topic = this.topic();
        const isFirstPost = 1 === this.page() && this.posts()[0]?.id === id;

        this.deletingPost.set(true);
        this.error.set(null);
        this.notice.set(null);

        try {
            await this.forumApi.deletePost(id);

            if (isFirstPost && null !== topic) {
                await this.router.navigate(['/forum/forum', topic.forumId]);

                return;
            }

            this.notice.set('Сообщение удалено.');
            await this.load();
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.deletingPost.set(false);
            this.pendingDelete.set(null);
        }
    }

    protected async deletePendingPost(): Promise<void> {
        const id = this.pendingDelete();

        if (null !== id) {
            await this.deletePost(id);
        }
    }

    protected onPostDeleteOpenChange(open: boolean): void {
        if (!open) {
            this.pendingDelete.set(null);
        }
    }

    protected async reply(): Promise<void> {
        const topic = this.topic();
        const message = this.replyMessage().trim();

        if (null === topic) {
            return;
        }

        if ('' === message) {
            this.error.set('Введите сообщение.');
            return;
        }

        if (this.replyFiles().length + ('' !== this.replyUrl().trim() ? 1 : 0) > FORUM_MAX_ATTACHMENTS) {
            this.error.set(`К сообщению можно прикрепить не более ${FORUM_MAX_ATTACHMENTS} файлов.`);
            return;
        }

        this.sending.set(true);
        this.error.set(null);
        this.notice.set(null);

        let created = false;

        try {
            const files = this.replyFiles();
            const url = this.replyUrl().trim();
            const post = await this.forumApi.createPost(topic.id, { message });
            created = true;
            this.replyMessage.set('');
            this.replyFiles.set([]);
            this.replyUrl.set('');

            try {
                await this.uploadAttachments(post.id, files, url);
            } catch (error) {
                this.pendingError = `Сообщение опубликовано, но вложения не загружены: ${describeError(error)}. Их можно добавить при редактировании сообщения.`;
                await this.showLastPage();

                return;
            }

            this.notice.set('Ответ добавлен.');
            await this.showLastPage();
        } catch (error) {
            if (!created) {
                this.error.set(describeError(error));
            }
        } finally {
            this.sending.set(false);
        }
    }

    protected async toggleSubscription(): Promise<void> {
        const topic = this.topic();

        if (null === topic) {
            return;
        }

        this.subscribing.set(true);
        this.error.set(null);
        this.notice.set(null);

        try {
            if (this.subscribed()) {
                await this.forumApi.unsubscribe(topic.id);
                this.subscribed.set(false);
                this.notice.set('Тема убрана из избранного.');
            } else {
                await this.forumApi.subscribe(topic.id);
                this.subscribed.set(true);
                this.notice.set('Тема добавлена в избранное.');
            }

            void this.notifications.refresh();
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.subscribing.set(false);
        }
    }

    protected async toggleClosed(): Promise<void> {
        const topic = this.topic();

        if (null === topic) {
            return;
        }

        await this.moderateTopic({ closed: !topic.closed });
    }

    protected async toggleSticky(): Promise<void> {
        const topic = this.topic();

        if (null === topic) {
            return;
        }

        await this.moderateTopic({ sticky: !topic.sticky });
    }

    protected async moveTopic(): Promise<void> {
        const topic = this.topic();
        const forum = this.forums().find((item) => String(item.id) === this.moveForumId());

        if (null === topic || undefined === forum) {
            return;
        }

        if (await this.moderateTopic({ forumId: forum.id })) {
            this.moveOpen.set(false);
        }
    }

    protected async deleteTopic(): Promise<void> {
        const topic = this.topic();

        if (null === topic) {
            return;
        }

        this.moderating.set(true);
        this.error.set(null);

        try {
            await this.forumApi.adminDeleteTopic(topic.id);
            void this.notifications.refresh();
            await this.router.navigate(['/forum/forum', topic.forumId]);
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.moderating.set(false);
            this.confirmDeleteTopic.set(false);
        }
    }

    private async moderateTopic(body: { closed?: boolean; sticky?: boolean; forumId?: number }): Promise<boolean> {
        const topic = this.topic();

        if (null === topic) {
            return false;
        }

        this.moderating.set(true);
        this.error.set(null);
        this.notice.set(null);

        try {
            const updated = await this.forumApi.adminUpdateTopic(topic.id, body);

            this.topic.set(updated);
            this.moveForumId.set(String(updated.forumId));
            this.notice.set('Тема обновлена.');
            await this.load();

            return true;
        } catch (error) {
            this.error.set(describeError(error));

            return false;
        } finally {
            this.moderating.set(false);
        }
    }

    private lightboxItem(image: HTMLImageElement): ImageLightboxItem {
        const attachment = this.attachmentForImage(image);
        const src = attachment?.previewUrl ?? (image.currentSrc || image.src);
        const downloadName = attachment?.originalName || this.imageFileName(src, image.alt);

        return {
            src,
            alt: image.alt || image.title || downloadName,
            downloadUrl: attachment?.url ?? src,
            downloadName,
        };
    }

    private attachmentForImage(image: HTMLImageElement): ForumAttachmentResponse | null {
        const rawSrc = image.getAttribute('src') ?? '';
        const match = /\/api\/forum\/attachments\/(\d+)\/(?:download|preview)(?:[?#]|$)/.exec(rawSrc);

        if (null === match) {
            return null;
        }

        const id = Number(match[1]);

        for (const post of this.posts()) {
            const attachment = post.attachments.find((item) => item.id === id);

            if (attachment) {
                return attachment;
            }
        }

        return null;
    }

    private imageFileName(src: string, alt: string): string {
        try {
            const name = decodeURIComponent(new URL(src, window.location.href).pathname.split('/').pop() ?? '');

            if ('' !== name) {
                return name;
            }
        } catch {
            // Fall back to the alt text when the image URL cannot be parsed.
        }

        return '' !== alt ? alt : 'image';
    }

    private async loadForums(): Promise<void> {
        try {
            this.forums.set((await this.forumApi.forums()).items);
        } catch {
            // The topic remains readable even if the admin move list cannot be loaded.
        }
    }

    private async load(): Promise<void> {
        const sequence = ++this.loadSequence;

        if (this.topicId() <= 0) {
            this.error.set('Тема не найдена.');
            this.topic.set(null);
            this.posts.set([]);
            this.loading.set(false);
            return;
        }

        this.loading.set(true);
        this.error.set(null);
        const postId = this.postParam();

        try {
            const detail =
                null === postId ? await this.forumApi.topic(this.topicId(), this.page()) : await this.forumApi.topic(this.topicId(), this.page(), postId);

            if (sequence !== this.loadSequence) {
                return;
            }

            this.topic.set(detail.topic);
            this.subscribed.set(detail.topic.subscribed);
            this.posts.set(detail.posts.items);
            this.total.set(detail.posts.total);
            this.page.set(detail.posts.page);
            this.perPage.set(detail.posts.perPage);
            this.moveForumId.set(String(detail.topic.forumId));
            this.highlightedPostId.set(postId);

            if (this.auth.authenticated() && detail.topic.subscribed) {
                void this.notifications.refresh();
            }

            if (null !== postId) {
                if (null !== this.scrollTimer) {
                    clearTimeout(this.scrollTimer);
                }

                this.scrollTimer = setTimeout(() => {
                    this.scrollTimer = null;

                    if (sequence === this.loadSequence) {
                        this.scrollToPost(postId);
                    }
                });
            }

            if (null !== this.pendingError) {
                this.error.set(this.pendingError);
                this.pendingError = null;
            }
        } catch (error) {
            if (sequence !== this.loadSequence) {
                return;
            }

            this.topic.set(null);
            this.posts.set([]);
            this.total.set(0);
            this.error.set(describeError(error));
        } finally {
            if (sequence === this.loadSequence) {
                this.loading.set(false);
            }
        }
    }

    private isFirstPost(id: number): boolean {
        return 1 === this.page() && this.posts()[0]?.id === id;
    }

    private async uploadAttachments(postId: number, files: readonly File[], url: string): Promise<void> {
        for (const file of files) {
            await this.forumApi.uploadAttachment(postId, file);
        }

        if ('' !== url) {
            await this.forumApi.uploadAttachment(postId, url);
        }
    }

    private async showLastPage(): Promise<void> {
        const nextPage = Math.max(1, Math.ceil((this.total() + 1) / Math.max(1, this.perPage())));

        if (nextPage === this.page()) {
            await this.load();
        } else {
            await this.goToPage(nextPage);
        }
    }

    private scrollToPost(id: number): void {
        document.getElementById(`post-${id}`)?.scrollIntoView?.({ block: 'start', behavior: 'smooth' });
    }
}
