import { TestBed } from '@angular/core/testing';
import { ActivatedRoute, Router, convertToParamMap, provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';
import { BehaviorSubject } from 'rxjs';

import { ForumApi } from '../../core/api/forum-api';
import { Auth } from '../../core/auth/auth';
import { Forum } from './forum';

describe('Forum', () => {
    const forumApi = {
        forums: vi.fn(),
        search: vi.fn(),
    };
    let authenticated = false;
    const auth = { authenticated: () => authenticated };
    const queryParams = new BehaviorSubject(convertToParamMap({}));
    const route = { queryParamMap: queryParams.asObservable() };

    beforeEach(async () => {
        vi.resetAllMocks();
        authenticated = false;
        queryParams.next(convertToParamMap({}));
        forumApi.forums.mockResolvedValue({
            items: [
                {
                    id: 1,
                    name: 'PHP',
                    description: 'PHP section',
                    position: 0,
                    topics: 2,
                    posts: 3,
                    lastPostAt: '2026-01-02T00:00:00Z',
                },
            ],
        });
        forumApi.search.mockResolvedValue({
            items: [
                {
                    postId: 100,
                    topicId: 10,
                    topicSubject: 'Тема про PHP',
                    forumId: 1,
                    forumName: 'PHP',
                    user: { id: 1, username: 'alice' },
                    createdAt: '2026-01-01T00:00:00Z',
                    snippet: 'Длинный текст с hello внутри',
                    highlightTerms: ['hello'],
                },
            ],
            total: 1,
            page: 1,
            perPage: 20,
        });

        await TestBed.configureTestingModule({
            imports: [Forum],
            providers: [
                { provide: ForumApi, useValue: forumApi },
                { provide: Auth, useValue: auth },
                provideRouter([]),
                { provide: ActivatedRoute, useValue: route },
                provideTaiga(),
            ],
        }).compileComponents();
    });

    it('renders forum sections', async () => {
        const fixture = TestBed.createComponent(Forum);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        expect(forumApi.forums).toHaveBeenCalled();
        expect(fixture.nativeElement.textContent).toContain('PHP');
        expect(fixture.nativeElement.textContent).not.toContain('2 тем');
        expect(fixture.nativeElement.querySelector('a[href="/forum/forum/1"] time')?.getAttribute('datetime')).toBe('2026-01-02T00:00:00Z');
        expect(fixture.nativeElement.querySelector('a[href="/forum/forum/1"]')).not.toBeNull();

        fixture.destroy();
    });

    it('shows the favorites link to authenticated users', async () => {
        authenticated = true;
        const fixture = TestBed.createComponent(Forum);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        expect(fixture.nativeElement.querySelector('a[href="/forum/subscriptions"]')).not.toBeNull();

        fixture.destroy();
    });

    it('renders search results with links to posts and highlighted matches', async () => {
        queryParams.next(convertToParamMap({ q: 'hello' }));
        const fixture = TestBed.createComponent(Forum);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        expect(forumApi.search).toHaveBeenCalledWith('hello', 1, 'relevance', null, null, null);
        const element = fixture.nativeElement as HTMLElement;

        expect(element.textContent).toContain('Тема про PHP');
        expect(element.querySelector('a[href="/forum/topic/10?post=100"]')).not.toBeNull();
        expect(element.querySelector('a[href="/user/profile/alice"]')).not.toBeNull();
        expect(element.querySelector('mark.forum__match')?.textContent).toBe('hello');
        expect(element.querySelector('.forum__snippet')?.textContent).toBe('Длинный текст с hello внутри');

        fixture.destroy();
    });

    it('highlights the word forms matched by the search engine', async () => {
        forumApi.search.mockResolvedValueOnce({
            items: [
                {
                    postId: 101,
                    topicId: 10,
                    topicSubject: 'Помогите убрать настройку',
                    forumId: 1,
                    forumName: 'PHP',
                    user: null,
                    createdAt: '2026-01-01T00:00:00Z',
                    snippet: 'менял темы в настройках экрана',
                    highlightTerms: ['настройку', 'настройках'],
                },
            ],
            total: 1,
            page: 1,
            perPage: 20,
        });
        queryParams.next(convertToParamMap({ q: 'настройка' }));
        const fixture = TestBed.createComponent(Forum);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const marks = Array.from((fixture.nativeElement as HTMLElement).querySelectorAll('mark.forum__match')).map((mark) => mark.textContent);

        expect(marks).toEqual(['настройку', 'настройках']);

        fixture.destroy();
    });

    it('shows the current sort in the toolbar without a query', async () => {
        queryParams.next(convertToParamMap({ sort: 'newest' }));
        const fixture = TestBed.createComponent(Forum);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        expect(fixture.nativeElement.querySelector('button[aria-label="Сортировка: Сначала новые"]')).not.toBeNull();
        expect(forumApi.forums).toHaveBeenCalled();

        fixture.destroy();
    });

    it('reads the search sort from query params', async () => {
        queryParams.next(convertToParamMap({ q: 'hello', sort: 'newest' }));
        const fixture = TestBed.createComponent(Forum);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));

        expect(forumApi.search).toHaveBeenCalledWith('hello', 1, 'newest', null, null, null);

        fixture.destroy();
    });

    it('filters forum posts by user from query params', async () => {
        queryParams.next(convertToParamMap({ user: 'alice' }));
        const fixture = TestBed.createComponent(Forum);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        expect(forumApi.search).toHaveBeenCalledWith('', 1, 'relevance', 'alice', null, null);
        expect(forumApi.forums).toHaveBeenCalled();
        expect(fixture.nativeElement.querySelector('button[aria-label="Убрать фильтр: Пользователь: alice"]')).not.toBeNull();

        fixture.destroy();
    });

    it('filters forum posts by forum and period from query params', async () => {
        queryParams.next(convertToParamMap({ forum: '1', period: 'week' }));
        const fixture = TestBed.createComponent(Forum);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        expect(forumApi.search).toHaveBeenCalledWith('', 1, 'relevance', null, 1, 'week');
        expect(fixture.nativeElement.querySelector('button[aria-label="Убрать фильтр: Раздел: PHP"]')).not.toBeNull();
        expect(fixture.nativeElement.querySelector('button[aria-label="Убрать фильтр: Период: за неделю"]')).not.toBeNull();

        fixture.destroy();
    });

    it('opens the filter drawer with forum, period and user filters', async () => {
        const fixture = TestBed.createComponent(Forum);

        await fixture.whenStable();
        fixture.detectChanges();

        const button = fixture.nativeElement.querySelector('button[aria-label="Фильтры"]') as HTMLButtonElement;

        button.click();
        fixture.detectChanges();

        const drawer = fixture.nativeElement.querySelector('tui-drawer') as HTMLElement | null;

        expect(drawer?.textContent).toContain('Раздел');
        expect(drawer?.textContent).toContain('Период');
        expect(drawer?.textContent).toContain('Пользователь');
        expect(drawer?.querySelectorAll('app-select')).toHaveLength(2);
        expect(drawer?.querySelector('input[placeholder="Точное имя"]')).not.toBeNull();
        expect(drawer?.textContent).not.toContain('Сортировка');

        fixture.destroy();
    });

    it('navigates to search with a query', async () => {
        const router = TestBed.inject(Router);

        vi.spyOn(router, 'navigate').mockResolvedValue(true);

        const fixture = TestBed.createComponent(Forum);

        fixture.detectChanges();
        await fixture.whenStable();

        const component = fixture.componentInstance as unknown as {
            q: { set(value: string): void };
            search(): Promise<void>;
        };

        component.q.set(' hello ');
        await component.search();

        expect(router.navigate).toHaveBeenCalledWith([], {
            relativeTo: route,
            queryParams: { q: 'hello', sort: null, page: null },
            queryParamsHandling: 'merge',
        });

        fixture.destroy();
    });

    it('navigates when the sort changes', async () => {
        queryParams.next(convertToParamMap({ q: 'hello' }));
        const router = TestBed.inject(Router);

        vi.spyOn(router, 'navigate').mockResolvedValue(true);

        const fixture = TestBed.createComponent(Forum);

        fixture.detectChanges();
        await fixture.whenStable();

        const component = fixture.componentInstance as unknown as {
            selectSort(value: string): void;
        };

        component.selectSort('oldest');

        expect(router.navigate).toHaveBeenCalledWith([], {
            relativeTo: route,
            queryParams: { sort: 'oldest', page: null },
            queryParamsHandling: 'merge',
        });

        fixture.destroy();
    });
});
