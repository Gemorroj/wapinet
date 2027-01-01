import { TestBed } from '@angular/core/testing';
import { ActivatedRoute, convertToParamMap, provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';
import { BehaviorSubject } from 'rxjs';

import { ForumApi } from '../../../core/api/forum-api';
import { ForumSubscriptions } from './subscriptions';

describe('ForumSubscriptions', () => {
    const forumApi = {
        subscriptions: vi.fn(),
    };
    const queryParams = new BehaviorSubject(convertToParamMap({}));
    const route = { queryParamMap: queryParams.asObservable() };

    const topic = {
        id: 10,
        forumId: 1,
        forumName: 'PHP',
        subject: 'Тема в избранном',
        user: { id: 1, username: 'alice' },
        createdAt: '2026-01-01T00:00:00Z',
        lastPostAt: '2026-01-02T00:00:00Z',
        lastPostId: 101,
        closed: false,
        sticky: false,
        views: 1,
        replies: 3,
        subscribed: true,
        hasNew: true,
    };

    beforeEach(async () => {
        vi.resetAllMocks();
        queryParams.next(convertToParamMap({}));
        forumApi.subscriptions.mockResolvedValue({
            items: [topic],
            total: 1,
            page: 1,
            perPage: 10,
        });

        await TestBed.configureTestingModule({
            imports: [ForumSubscriptions],
            providers: [{ provide: ForumApi, useValue: forumApi }, provideRouter([]), { provide: ActivatedRoute, useValue: route }, provideTaiga()],
        }).compileComponents();
    });

    it('renders subscribed topics with new posts', async () => {
        const fixture = TestBed.createComponent(ForumSubscriptions);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const element = fixture.nativeElement as HTMLElement;

        expect(forumApi.subscriptions).toHaveBeenCalledWith(1);
        expect(element.textContent).toContain('Тема в избранном');
        expect(element.querySelector('[tuiBadge]')?.textContent).toContain('новое');
        expect(element.querySelector('a[href="/forum/topic/10"]')).not.toBeNull();
        expect(element.querySelector('a[href="/forum/topic/10?post=101"]')).not.toBeNull();
        expect(element.textContent).not.toContain('Отметить прочитанными');

        fixture.destroy();
    });

    it('reads the page from query params', async () => {
        queryParams.next(convertToParamMap({ page: '2' }));
        const fixture = TestBed.createComponent(ForumSubscriptions);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));

        expect(forumApi.subscriptions).toHaveBeenCalledWith(2);

        fixture.destroy();
    });
});
