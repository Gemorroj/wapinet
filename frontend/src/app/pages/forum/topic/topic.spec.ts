import { TestBed } from '@angular/core/testing';
import { By } from '@angular/platform-browser';
import { ActivatedRoute, Router, convertToParamMap, provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';
import { BehaviorSubject } from 'rxjs';

import { ForumApi } from '../../../core/api/forum-api';
import { NotificationsStore } from '../../../core/api/notifications-store';
import { Auth } from '../../../core/auth/auth';
import { ActionMenu } from '../../../shared/action-menu/action-menu';
import { ForumTopicPage } from './topic';

describe('ForumTopicPage', () => {
    const forumApi = {
        topic: vi.fn(),
        forums: vi.fn(),
        createPost: vi.fn(),
        updatePost: vi.fn(),
        deletePost: vi.fn(),
        uploadAttachment: vi.fn(),
        adminUpdateTopic: vi.fn(),
        adminDeleteTopic: vi.fn(),
        subscribe: vi.fn(),
        unsubscribe: vi.fn(),
    };
    let authenticated = false;
    let admin = false;
    const auth = { authenticated: () => authenticated, isAdmin: () => admin };
    const params = new BehaviorSubject(convertToParamMap({ id: '10' }));
    const queryParams = new BehaviorSubject(convertToParamMap({}));
    const route = { paramMap: params.asObservable(), queryParamMap: queryParams.asObservable() };

    beforeEach(async () => {
        vi.resetAllMocks();
        authenticated = false;
        admin = false;
        params.next(convertToParamMap({ id: '10' }));
        queryParams.next(convertToParamMap({}));
        forumApi.forums.mockResolvedValue({
            items: [{ id: 1, name: 'PHP', description: null, position: 0, topics: 1, posts: 1 }],
        });
        forumApi.topic.mockResolvedValue({
            topic: {
                id: 10,
                forumId: 1,
                forumName: 'PHP',
                subject: 'Тема',
                user: { id: 1, username: 'alice' },
                createdAt: '2026-01-01T00:00:00Z',
                lastPostAt: '2026-01-01T00:00:00Z',
                lastPostId: 101,
                closed: false,
                sticky: false,
                views: 1,
                replies: 1,
                subscribed: false,
                hasNew: false,
            },
            posts: {
                items: [
                    {
                        id: 100,
                        topicId: 10,
                        user: { id: 1, username: 'alice' },
                        avatarUrl: 'https://gravatar.com/avatar/1',
                        isOnline: true,
                        message: '[b]Привет[/b] [img]/api/forum/attachments/600/download[/img]',
                        messageHtml:
                            '<strong>Привет</strong><a href="/api/forum/attachments/600/download"><img class="bb" src="/api/forum/attachments/600/download" alt="" /></a>',
                        createdAt: '2026-01-01T00:00:00Z',
                        updatedAt: null,
                        attachments: [
                            {
                                id: 600,
                                originalName: '8bit.png',
                                mimeType: 'image/png',
                                fileSize: 100,
                                downloads: 1,
                                url: '/api/forum/attachments/600/download',
                                previewUrl: '/api/forum/attachments/600/preview',
                            },
                        ],
                        canEdit: false,
                        canDelete: false,
                    },
                    {
                        id: 101,
                        topicId: 10,
                        user: null,
                        avatarUrl: 'https://gravatar.com/avatar/0',
                        isOnline: false,
                        message: 'Гость',
                        messageHtml: 'Гость',
                        createdAt: '2026-01-02T00:00:00Z',
                        updatedAt: null,
                        attachments: [
                            {
                                id: 500,
                                originalName: 'file.txt',
                                mimeType: 'text/plain',
                                fileSize: 10,
                                downloads: 2,
                                url: '/api/forum/attachments/500/download',
                                previewUrl: null,
                            },
                        ],
                        canEdit: false,
                        canDelete: false,
                    },
                ],
                total: 2,
                page: 1,
                perPage: 20,
            },
        });
        forumApi.createPost.mockResolvedValue({ id: 102 });
        forumApi.uploadAttachment.mockResolvedValue({ id: 501 });

        await TestBed.configureTestingModule({
            imports: [ForumTopicPage],
            providers: [
                { provide: ForumApi, useValue: forumApi },
                { provide: NotificationsStore, useValue: { refresh: vi.fn() } },
                { provide: Auth, useValue: auth },
                provideRouter([]),
                { provide: ActivatedRoute, useValue: route },
                provideTaiga(),
            ],
        }).compileComponents();
    });

    it('renders topic posts and attachments', async () => {
        const fixture = TestBed.createComponent(ForumTopicPage);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        expect(forumApi.topic).toHaveBeenCalledWith(10, 1);
        const element = fixture.nativeElement as HTMLElement;

        expect(element.textContent).toContain('Тема');
        expect(element.textContent).toContain('1 ответ');
        expect(element.textContent).toContain('1 просмотр');
        expect(element.textContent).toContain('alice');
        expect(element.textContent).toContain('Аноним');
        expect(element.querySelector('a[href="/user/profile/alice"]')).not.toBeNull();
        expect(element.querySelectorAll('app-user-avatar')).toHaveLength(2);
        expect(element.querySelector('app-user-avatar [tuiAvatar]')?.getAttribute('data-size')).toBe('xs');
        expect(element.querySelector('app-user-avatar img')?.getAttribute('alt')).toBe('alice');
        expect(element.querySelector('a[href="/api/forum/attachments/500/download"]')).not.toBeNull();
        expect(element.querySelector('.forum-topic__attachments img')).toBeNull();

        fixture.destroy();
    });

    it('opens post images in a lightbox instead of downloading', async () => {
        const fixture = TestBed.createComponent(ForumTopicPage);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const element = fixture.nativeElement as HTMLElement;
        const image = element.querySelector('.forum-topic__text img.bb') as HTMLImageElement;
        const event = new MouseEvent('click', { bubbles: true, cancelable: true });

        image.dispatchEvent(event);
        fixture.detectChanges();

        expect(event.defaultPrevented).toBe(true);
        expect(element.querySelector('.lightbox__image')?.getAttribute('src')).toBe('/api/forum/attachments/600/preview');
        expect(element.querySelector('.lightbox__actions a[download]')?.getAttribute('href')).toBe('/api/forum/attachments/600/download');
        expect(element.querySelector('.lightbox__actions a[download]')?.getAttribute('download')).toBe('8bit.png');
        expect(element.querySelector('.lightbox__title')?.textContent?.trim()).toBe('8bit.png');

        fixture.destroy();
    });

    it('links to individual posts and resolves a post permalink', async () => {
        queryParams.next(convertToParamMap({ post: '101' }));
        const fixture = TestBed.createComponent(ForumTopicPage);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        expect(forumApi.topic).toHaveBeenCalledWith(10, 1, 101);
        const element = fixture.nativeElement as HTMLElement;
        const permalink = element.querySelector('a.forum-topic__permalink') as HTMLAnchorElement | null;

        expect(permalink?.getAttribute('href')).toBe('/forum/topic/10?post=100');
        expect(element.querySelector('#post-101')?.classList.contains('forum-topic__post_target')).toBe(true);

        fixture.destroy();
    });

    it('creates a reply and uploads attachments', async () => {
        authenticated = true;
        const fixture = TestBed.createComponent(ForumTopicPage);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            replyMessage: { set(value: string): void };
            replyFiles: { set(value: File[]): void };
            replyUrl: { set(value: string): void };
            reply(): Promise<void>;
        };

        component.replyMessage.set('Ответ');
        component.replyFiles.set([new File(['data'], 'note.txt', { type: 'text/plain' })]);
        component.replyUrl.set('https://example.com/file.txt');
        await component.reply();

        expect(forumApi.createPost).toHaveBeenCalledWith(10, { message: 'Ответ' });
        expect(forumApi.uploadAttachment).toHaveBeenCalledWith(102, expect.any(File));
        expect(forumApi.uploadAttachment).toHaveBeenCalledWith(102, 'https://example.com/file.txt');

        fixture.destroy();
    });

    it('uploads attachments when editing a post', async () => {
        const fixture = TestBed.createComponent(ForumTopicPage);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            startEdit(post: { id: number; message: string }): void;
            editMessage: { set(value: string): void };
            editFiles: { set(value: File[]): void };
            editUrl: { set(value: string): void };
            saveEdit(id: number): Promise<void>;
        };

        component.startEdit({ id: 100, message: 'Старый текст' });
        component.editMessage.set('Новый текст');
        component.editFiles.set([new File(['data'], 'note.txt', { type: 'text/plain' })]);
        component.editUrl.set('https://example.com/file.txt');
        await component.saveEdit(100);

        expect(forumApi.updatePost).toHaveBeenCalledWith(100, { message: 'Новый текст' });
        expect(forumApi.uploadAttachment).toHaveBeenCalledWith(100, expect.any(File));
        expect(forumApi.uploadAttachment).toHaveBeenCalledWith(100, 'https://example.com/file.txt');

        fixture.destroy();
    });

    it('rejects more than five attachments in a reply', async () => {
        authenticated = true;
        const fixture = TestBed.createComponent(ForumTopicPage);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            replyMessage: { set(value: string): void };
            replyFiles: { set(value: File[]): void };
            replyUrl: { set(value: string): void };
            error: { (): string | null };
            reply(): Promise<void>;
        };

        component.replyMessage.set('Ответ');
        component.replyFiles.set(Array.from({ length: 5 }, (_, index) => new File(['data'], `note_${index}.txt`, { type: 'text/plain' })));
        component.replyUrl.set('https://example.com/file.txt');
        await component.reply();

        expect(forumApi.createPost).not.toHaveBeenCalled();
        expect(forumApi.uploadAttachment).not.toHaveBeenCalled();
        expect(component.error()).toContain('не более 5 файлов');

        fixture.destroy();
    });

    it('counts existing attachments when editing a post', async () => {
        const fixture = TestBed.createComponent(ForumTopicPage);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            startEdit(post: { id: number; message: string }): void;
            editMessage: { set(value: string): void };
            editFiles: { set(value: File[]): void };
            editUrl: { set(value: string): void };
            error: { (): string | null };
            saveEdit(id: number): Promise<void>;
        };

        component.startEdit({ id: 100, message: 'Старый текст' });
        component.editMessage.set('Новый текст');
        component.editFiles.set(Array.from({ length: 5 }, (_, index) => new File(['data'], `note_${index}.txt`, { type: 'text/plain' })));
        await component.saveEdit(100);

        expect(forumApi.updatePost).not.toHaveBeenCalled();
        expect(component.error()).toContain('не более 5 файлов');

        fixture.destroy();
    });

    it('keeps a published reply when attachment upload fails', async () => {
        authenticated = true;
        forumApi.uploadAttachment.mockRejectedValueOnce(new Error('upload failed'));
        const fixture = TestBed.createComponent(ForumTopicPage);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            replyMessage: { (): string; set(value: string): void };
            replyFiles: { (): File[]; set(value: File[]): void };
            error: { (): string | null };
            reply(): Promise<void>;
        };

        component.replyMessage.set('Ответ');
        component.replyFiles.set([new File(['data'], 'note.txt', { type: 'text/plain' })]);
        await component.reply();

        expect(forumApi.createPost).toHaveBeenCalledTimes(1);
        expect(component.replyMessage()).toBe('');
        expect(component.replyFiles()).toEqual([]);
        expect(component.error()).toContain('Сообщение опубликовано, но вложения не загружены');

        fixture.destroy();
    });

    it('allows administrators to moderate the topic', async () => {
        admin = true;
        authenticated = true;
        forumApi.adminUpdateTopic.mockResolvedValue({
            id: 10,
            forumId: 1,
            forumName: 'PHP',
            subject: 'Тема',
            user: null,
            createdAt: '2026-01-01T00:00:00Z',
            lastPostAt: '2026-01-01T00:00:00Z',
            lastPostId: 101,
            closed: true,
            sticky: false,
            views: 1,
            replies: 1,
            subscribed: false,
            hasNew: false,
        });

        const fixture = TestBed.createComponent(ForumTopicPage);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            toggleClosed(): Promise<void>;
            onTopicAction(action: string): void;
            confirmDeleteTopic: { (): boolean; set(value: boolean): void };
        };
        const element = fixture.nativeElement as HTMLElement;
        const menuElement = fixture.debugElement.query(By.directive(ActionMenu));
        const menu = menuElement.componentInstance as ActionMenu;
        const trigger = element.querySelector('.forum-topic__head app-action-menu > button') as HTMLButtonElement;

        expect(trigger.getAttribute('aria-label')).toBe('Действия с темой');
        expect(menu.items().map((item) => item.label)).toEqual(['Закрыть тему', 'Закрепить тему', 'Переместить…', 'Удалить тему']);
        expect(menu.items()[3].destructive).toBe(true);
        expect(element.querySelector('.app-action-group')).toBeNull();

        component.onTopicAction('delete');

        expect(component.confirmDeleteTopic()).toBe(true);

        component.confirmDeleteTopic.set(false);
        component.onTopicAction('move');

        await component.toggleClosed();

        expect(forumApi.adminUpdateTopic).toHaveBeenCalledWith(10, { closed: true });

        fixture.destroy();
    });

    it('moves a topic by forum id when section names are duplicated', async () => {
        admin = true;
        authenticated = true;
        forumApi.forums.mockResolvedValueOnce({
            items: [
                { id: 1, name: 'PHP', description: null, position: 0, topics: 1, posts: 1 },
                { id: 2, name: 'PHP', description: null, position: 1, topics: 0, posts: 0 },
            ],
        });
        forumApi.adminUpdateTopic.mockResolvedValue({
            id: 10,
            forumId: 2,
            forumName: 'PHP',
            subject: 'Тема',
            user: null,
            createdAt: '2026-01-01T00:00:00Z',
            lastPostAt: '2026-01-01T00:00:00Z',
            lastPostId: 101,
            closed: false,
            sticky: false,
            views: 1,
            replies: 1,
            subscribed: false,
            hasNew: false,
        });

        const fixture = TestBed.createComponent(ForumTopicPage);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            moveForumId: { set(value: string): void };
            moveTopic(): Promise<void>;
        };

        component.moveForumId.set('2');
        await component.moveTopic();

        expect(forumApi.adminUpdateTopic).toHaveBeenCalledWith(10, { forumId: 2 });

        fixture.destroy();
    });

    it('subscribes and unsubscribes to the topic', async () => {
        authenticated = true;
        forumApi.subscribe.mockResolvedValue(undefined);
        forumApi.unsubscribe.mockResolvedValue(undefined);

        const fixture = TestBed.createComponent(ForumTopicPage);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            toggleSubscription(): Promise<void>;
            subscribed: { (): boolean };
            notice: { (): string | null };
        };
        const element = fixture.nativeElement as HTMLElement;
        const button = element.querySelector('.forum-topic__actions button') as HTMLButtonElement;

        expect(button.textContent).toContain('В избранное');
        expect(button.getAttribute('aria-pressed')).toBe('false');

        await component.toggleSubscription();
        fixture.detectChanges();

        expect(forumApi.subscribe).toHaveBeenCalledWith(10);
        expect(component.subscribed()).toBe(true);
        expect(component.notice()).toBe('Тема добавлена в избранное.');
        expect(button.textContent).toContain('В избранном');
        expect(button.getAttribute('aria-pressed')).toBe('true');

        await component.toggleSubscription();
        fixture.detectChanges();

        expect(forumApi.unsubscribe).toHaveBeenCalledWith(10);
        expect(component.subscribed()).toBe(false);
        expect(component.notice()).toBe('Тема убрана из избранного.');
        expect(button.textContent).toContain('В избранное');

        fixture.destroy();
    });
});
