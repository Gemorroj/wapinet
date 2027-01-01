import { TestBed } from '@angular/core/testing';
import { ActivatedRoute, Router, convertToParamMap, provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';

import { ForumApi } from '../../../core/api/forum-api';
import { ForumTopicForm } from './topic-form';

describe('ForumTopicForm', () => {
    const forumApi = {
        forums: vi.fn(),
        createTopic: vi.fn(),
        topic: vi.fn(),
        uploadAttachment: vi.fn(),
    };

    beforeEach(async () => {
        vi.resetAllMocks();
        forumApi.forums.mockResolvedValue({
            items: [{ id: 1, name: 'PHP', description: null, position: 0, topics: 1, posts: 1 }],
        });
        forumApi.createTopic.mockResolvedValue({ id: 10 });
        forumApi.topic.mockResolvedValue({ posts: { items: [{ id: 100 }] } });
        forumApi.uploadAttachment.mockResolvedValue({ id: 501 });

        await TestBed.configureTestingModule({
            imports: [ForumTopicForm],
            providers: [
                { provide: ForumApi, useValue: forumApi },
                provideRouter([]),
                {
                    provide: ActivatedRoute,
                    useValue: { snapshot: { paramMap: convertToParamMap({ forumId: '1' }) } },
                },
                provideTaiga(),
            ],
        }).compileComponents();
    });

    it('validates and creates a topic', async () => {
        const fixture = TestBed.createComponent(ForumTopicForm);
        const router = TestBed.inject(Router);

        vi.spyOn(router, 'navigate').mockResolvedValue(true);
        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            subject: { set(value: string): void };
            message: { set(value: string): void };
            save(): Promise<void>;
        };

        await component.save();
        fixture.detectChanges();

        expect(forumApi.createTopic).not.toHaveBeenCalled();
        expect(fixture.nativeElement.textContent).toContain('Укажите тему.');
        expect(fixture.nativeElement.querySelector('form')).not.toBeNull();

        component.subject.set(' Новая тема ');
        component.message.set(' Текст ');
        await component.save();

        expect(forumApi.createTopic).toHaveBeenCalledWith({ forumId: 1, subject: 'Новая тема', message: 'Текст' });
        expect(router.navigate).toHaveBeenCalledWith(['/forum/topic', 10]);

        fixture.destroy();
    });

    it('links to the created topic when attachment upload fails', async () => {
        forumApi.createTopic.mockResolvedValueOnce({ id: 10, lastPostId: 100 });
        forumApi.uploadAttachment.mockRejectedValueOnce(new Error('upload failed'));
        const fixture = TestBed.createComponent(ForumTopicForm);
        const router = TestBed.inject(Router);

        vi.spyOn(router, 'navigate').mockResolvedValue(true);
        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            subject: { set(value: string): void };
            message: { set(value: string): void };
            fileUrl: { set(value: string): void };
            save(): Promise<void>;
        };

        component.subject.set('Тема');
        component.message.set('Текст');
        component.fileUrl.set('https://example.com/file.txt');
        await component.save();
        fixture.detectChanges();

        expect(router.navigate).not.toHaveBeenCalled();
        expect(fixture.nativeElement.textContent).toContain('Тема создана, но вложения не загружены');
        expect(fixture.nativeElement.querySelector('a[href="/forum/topic/10"]')).not.toBeNull();
        expect(fixture.nativeElement.querySelector('form')).toBeNull();

        fixture.destroy();
    });

    it('keeps the form after a topic creation error', async () => {
        forumApi.createTopic.mockRejectedValueOnce(new Error('Сервер недоступен'));
        const fixture = TestBed.createComponent(ForumTopicForm);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            subject: { set(value: string): void };
            message: { set(value: string): void };
            save(): Promise<void>;
        };

        component.subject.set('Тема');
        component.message.set('Текст');
        await component.save();
        fixture.detectChanges();

        expect(fixture.nativeElement.textContent).toContain('Сервер недоступен');
        expect(fixture.nativeElement.querySelector('form')).not.toBeNull();

        fixture.destroy();
    });

    it('uploads an attachment by url', async () => {
        const fixture = TestBed.createComponent(ForumTopicForm);
        const router = TestBed.inject(Router);

        vi.spyOn(router, 'navigate').mockResolvedValue(true);
        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            subject: { set(value: string): void };
            message: { set(value: string): void };
            fileUrl: { set(value: string): void };
            save(): Promise<void>;
        };

        component.subject.set('Тема');
        component.message.set('Текст');
        component.fileUrl.set('https://example.com/file.txt');
        await component.save();

        expect(forumApi.topic).toHaveBeenCalledWith(10);
        expect(forumApi.uploadAttachment).toHaveBeenCalledWith(100, 'https://example.com/file.txt');

        fixture.destroy();
    });

    it('rejects more than five attachments before creating a topic', async () => {
        const fixture = TestBed.createComponent(ForumTopicForm);
        const router = TestBed.inject(Router);

        vi.spyOn(router, 'navigate').mockResolvedValue(true);
        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            subject: { set(value: string): void };
            message: { set(value: string): void };
            files: { set(value: File[]): void };
            fileUrl: { set(value: string): void };
            error: { (): string | null };
            save(): Promise<void>;
        };

        component.subject.set('Тема');
        component.message.set('Текст');
        component.files.set(Array.from({ length: 5 }, (_, index) => new File(['data'], `note_${index}.txt`, { type: 'text/plain' })));
        component.fileUrl.set('https://example.com/file.txt');
        await component.save();

        expect(forumApi.createTopic).not.toHaveBeenCalled();
        expect(router.navigate).not.toHaveBeenCalled();
        expect(component.error()).toContain('не более 5 файлов');

        fixture.destroy();
    });
});
