import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { TuiButton, TuiInput, TuiLoader, TuiNotificationDirective, TuiTextfield } from '@taiga-ui/core';
import { TuiCardLarge } from '@taiga-ui/layout';

import { describeError } from '../../../core/api/problem-details';
import { FORUM_MAX_ATTACHMENTS, ForumApi } from '../../../core/api/forum-api';
import { BbcodeEditor } from '../../../shared/bbcode-editor/bbcode-editor';
import { Breadcrumb, Breadcrumbs } from '../../../shared/breadcrumbs/breadcrumbs';
import { FileSource } from '../../../shared/file-source/file-source';

@Component({
    imports: [
        BbcodeEditor,
        Breadcrumbs,
        FileSource,
        FormsModule,
        RouterLink,
        TuiButton,
        TuiCardLarge,
        TuiInput,
        TuiLoader,
        TuiNotificationDirective,
        TuiTextfield,
    ],
    selector: 'app-forum-topic-form',
    styleUrl: './topic-form.css',
    templateUrl: './topic-form.html',
})
export class ForumTopicForm implements OnInit {
    private readonly forumApi = inject(ForumApi);
    private readonly route = inject(ActivatedRoute);
    private readonly router = inject(Router);

    protected readonly forumId = signal(0);
    protected readonly forumName = signal('');
    protected readonly subject = signal('');
    protected readonly message = signal('');
    protected readonly files = signal<File[]>([]);
    protected readonly fileUrl = signal('');
    protected readonly loading = signal(false);
    protected readonly saving = signal(false);
    protected readonly forumLoaded = signal(false);
    protected readonly error = signal<string | null>(null);
    protected readonly createdTopicId = signal<number | null>(null);
    protected readonly breadcrumbs = computed<Breadcrumb[]>(() => [
        { label: 'Главная', link: '/' },
        { label: 'Форум', link: '/forum' },
        { label: this.forumName() || 'Раздел', link: this.forumId() > 0 ? `/forum/forum/${this.forumId()}` : '/forum' },
        { label: 'Новая тема' },
    ]);

    async ngOnInit(): Promise<void> {
        const id = Number(this.route.snapshot.paramMap.get('forumId'));

        if (!Number.isInteger(id) || id <= 0) {
            this.error.set('Раздел не найден.');
            return;
        }

        this.forumId.set(id);
        this.loading.set(true);

        try {
            const forum = (await this.forumApi.forums()).items.find((item) => item.id === id);

            if (!forum) {
                this.error.set('Раздел не найден.');
                return;
            }

            this.forumName.set(forum.name);
            this.forumLoaded.set(true);
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.loading.set(false);
        }
    }

    protected async save(): Promise<void> {
        const subject = this.subject().trim();
        const message = this.message().trim();

        if ('' === subject) {
            this.error.set('Укажите тему.');
            return;
        }

        if ('' === message) {
            this.error.set('Введите сообщение.');
            return;
        }

        if (this.files().length + ('' !== this.fileUrl().trim() ? 1 : 0) > FORUM_MAX_ATTACHMENTS) {
            this.error.set(`К сообщению можно прикрепить не более ${FORUM_MAX_ATTACHMENTS} файлов.`);
            return;
        }

        this.saving.set(true);
        this.error.set(null);
        this.createdTopicId.set(null);

        try {
            const topic = await this.forumApi.createTopic({
                forumId: this.forumId(),
                subject,
                message,
            });
            this.createdTopicId.set(topic.id);

            const files = this.files();
            const url = this.fileUrl().trim();

            if (files.length > 0 || '' !== url) {
                try {
                    const postId = topic.lastPostId ?? (await this.forumApi.topic(topic.id)).posts.items[0]?.id;

                    if (undefined !== postId) {
                        for (const file of files) {
                            await this.forumApi.uploadAttachment(postId, file);
                        }

                        if ('' !== url) {
                            await this.forumApi.uploadAttachment(postId, url);
                        }
                    }
                } catch (error) {
                    this.error.set(`Тема создана, но вложения не загружены: ${describeError(error)}. Их можно добавить при редактировании первого сообщения.`);

                    return;
                }
            }

            await this.router.navigate(['/forum/topic', topic.id]);
        } catch (error) {
            if (null === this.createdTopicId()) {
                this.error.set(describeError(error));
            }
        } finally {
            this.saving.set(false);
        }
    }
}
