import { TestBed } from '@angular/core/testing';
import { ActivatedRoute, convertToParamMap, provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';
import { BehaviorSubject } from 'rxjs';

import { ForumApi } from '../../../core/api/forum-api';
import { Auth } from '../../../core/auth/auth';
import { ForumTopics } from './topics';

describe('ForumTopics', () => {
    const forumApi = {
        forums: vi.fn(),
        topics: vi.fn(),
    };
    const params = new BehaviorSubject(convertToParamMap({ id: '1' }));
    const queryParams = new BehaviorSubject(convertToParamMap({}));
    const route = { paramMap: params.asObservable(), queryParamMap: queryParams.asObservable() };

    beforeEach(async () => {
        vi.resetAllMocks();
        params.next(convertToParamMap({ id: '1' }));
        queryParams.next(convertToParamMap({}));
        forumApi.forums.mockResolvedValue({
            items: [{ id: 1, name: 'PHP', description: null, position: 0, topics: 1, posts: 1 }],
        });
        forumApi.topics.mockResolvedValue({
            items: [
                {
                    id: 10,
                    forumId: 1,
                    forumName: 'PHP',
                    subject: 'Тема',
                    user: { id: 1, username: 'alice' },
                    createdAt: '2026-01-01T00:00:00Z',
                    lastPostAt: '2026-01-02T00:00:00Z',
                    lastPostId: 101,
                    closed: true,
                    sticky: true,
                    views: 3367229,
                    replies: 3,
                    subscribed: true,
                    hasNew: false,
                },
            ],
            total: 1,
            page: 1,
            perPage: 10,
        });

        await TestBed.configureTestingModule({
            imports: [ForumTopics],
            providers: [
                { provide: ForumApi, useValue: forumApi },
                { provide: Auth, useValue: { authenticated: () => false } },
                provideRouter([]),
                { provide: ActivatedRoute, useValue: route },
                provideTaiga(),
            ],
        }).compileComponents();
    });

    it('reads the route and renders topics', async () => {
        const fixture = TestBed.createComponent(ForumTopics);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        expect(forumApi.topics).toHaveBeenCalledWith(1, 1);
        expect(fixture.nativeElement.textContent).toContain('Тема');
        expect(fixture.nativeElement.querySelector('.forum-topics__icon[aria-label="Закреплена"]')).not.toBeNull();
        expect(fixture.nativeElement.querySelector('.forum-topics__icon[aria-label="Закрыта"]')).not.toBeNull();
        expect(fixture.nativeElement.querySelector('.forum-topics__icon[aria-label="В избранном"]')).not.toBeNull();
        expect(fixture.nativeElement.querySelector('a[href="/forum/topic/10"]')).not.toBeNull();
        expect(fixture.nativeElement.querySelector('a[href="/forum/topic/10?post=101"]')).not.toBeNull();
        expect(fixture.nativeElement.querySelector('a[href="/user/profile/alice"]')).not.toBeNull();
        expect(fixture.nativeElement.textContent as string).toContain('3 ответа');
        expect(fixture.nativeElement.textContent as string).not.toContain('просмотров');

        fixture.destroy();
    });

    it('reads the page from query params', async () => {
        queryParams.next(convertToParamMap({ page: '2' }));

        const fixture = TestBed.createComponent(ForumTopics);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));

        expect(forumApi.topics).toHaveBeenCalledWith(1, 2);

        fixture.destroy();
    });
});
