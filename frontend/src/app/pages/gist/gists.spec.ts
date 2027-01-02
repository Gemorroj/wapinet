import { TestBed } from '@angular/core/testing';
import { ActivatedRoute, Router, convertToParamMap, provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';
import { BehaviorSubject } from 'rxjs';

import { Auth } from '../../core/auth/auth';
import { GistsApi } from '../../core/api/gists-api';
import { Gists } from './gists';

describe('Gists', () => {
    const list = vi.fn().mockResolvedValue({
        items: [
            {
                id: 1,
                subject: 'Первая запись',
                createdAt: '2026-01-01T12:00:00+00:00',
                updatedAt: null,
                user: { id: 1, username: 'alice' },
                avatarUrl: 'https://gravatar.com/avatar/1',
                isOnline: true,
                canEdit: false,
                canDelete: false,
            },
        ],
        total: 1,
        page: 1,
        perPage: 10,
    });
    let authenticated = false;
    const auth = { authenticated: () => authenticated, user: () => null };
    const queryParams = new BehaviorSubject(convertToParamMap({}));
    const route = {
        snapshot: { data: {} },
        queryParamMap: queryParams.asObservable(),
    };

    beforeEach(async () => {
        authenticated = false;
        list.mockClear();
        queryParams.next(convertToParamMap({}));

        await TestBed.configureTestingModule({
            imports: [Gists],
            providers: [
                { provide: GistsApi, useValue: { list } },
                { provide: Auth, useValue: auth },
                provideRouter([]),
                { provide: ActivatedRoute, useValue: route },
                provideTaiga(),
            ],
        }).compileComponents();
    });

    it('renders blog posts', async () => {
        const fixture = TestBed.createComponent(Gists);

        await fixture.whenStable();
        fixture.detectChanges();

        expect(list).toHaveBeenCalledWith({
            filter: { q: null, user: null },
            page: 1,
            sort: 'newest',
        });
        expect(fixture.nativeElement.textContent).toContain('Первая запись');
        expect(fixture.nativeElement.textContent).toContain('alice');
        expect(fixture.nativeElement.querySelector('a[href="/user/profile/alice"]')).not.toBeNull();

        fixture.destroy();
    });

    it('shows the current sort and filter button in the toolbar', async () => {
        authenticated = true;
        queryParams.next(convertToParamMap({ sort: 'relevance' }));

        const fixture = TestBed.createComponent(Gists);

        await fixture.whenStable();
        fixture.detectChanges();

        expect(fixture.nativeElement.querySelector('button[aria-label="Сортировка: По релевантности"]')).not.toBeNull();
        expect(fixture.nativeElement.querySelector('button[aria-label="Фильтры"]')).not.toBeNull();
        expect(fixture.nativeElement.querySelector('button[aria-label="Мои записи"]')).toBeNull();

        fixture.destroy();
    });

    it('filters blog posts by user from query params', async () => {
        queryParams.next(convertToParamMap({ user: 'alice' }));

        const fixture = TestBed.createComponent(Gists);

        await fixture.whenStable();
        fixture.detectChanges();

        expect(list).toHaveBeenLastCalledWith({
            filter: { q: null, user: 'alice' },
            page: 1,
            sort: 'newest',
        });
        expect(fixture.nativeElement.querySelector('button[aria-label="Убрать фильтр: Пользователь: alice"]')).not.toBeNull();

        fixture.destroy();
    });

    it('opens the filter drawer with only the user filter', async () => {
        const fixture = TestBed.createComponent(Gists);

        await fixture.whenStable();
        fixture.detectChanges();

        const button = fixture.nativeElement.querySelector('button[aria-label="Фильтры"]') as HTMLButtonElement;

        button.click();
        fixture.detectChanges();

        const drawer = fixture.nativeElement.querySelector('tui-drawer') as HTMLElement | null;

        expect(drawer?.textContent).toContain('Пользователь');
        expect(drawer?.textContent).not.toContain('Мои записи');
        expect(drawer?.querySelector('input[placeholder="Точное имя"]')).not.toBeNull();

        fixture.destroy();
    });

    it('offers to reset filters when nothing is found', async () => {
        list.mockResolvedValueOnce({ items: [], total: 0, page: 1, perPage: 20 });
        queryParams.next(convertToParamMap({ q: 'missing' }));

        const fixture = TestBed.createComponent(Gists);

        await fixture.whenStable();
        fixture.detectChanges();

        const text = fixture.nativeElement.textContent as string;

        expect(text).toContain('Ничего не найдено.');
        expect(text).toContain('Сбросить всё');

        fixture.destroy();
    });

    it('keeps drawer filter changes as a draft until applied', async () => {
        queryParams.next(convertToParamMap({ q: 'hello', user: 'alice', sort: 'oldest' }));
        const router = TestBed.inject(Router);
        const navigate = vi.spyOn(router, 'navigate').mockResolvedValue(true);
        const fixture = TestBed.createComponent(Gists);

        await fixture.whenStable();
        fixture.detectChanges();

        (fixture.nativeElement.querySelector('button[aria-label="Фильтры"]') as HTMLButtonElement).click();
        fixture.detectChanges();

        const drawer = fixture.nativeElement.querySelector('tui-drawer') as HTMLElement;
        const user = drawer.querySelector('input[placeholder="Точное имя"]') as HTMLInputElement;

        expect(user.value).toBe('alice');
        user.value = 'bob';
        user.dispatchEvent(new Event('input'));
        fixture.detectChanges();

        const chips = fixture.nativeElement.querySelector('.app-filter-chips') as HTMLElement;

        expect(chips.textContent).toContain('Поиск: hello');
        expect(chips.textContent).toContain('Пользователь: alice');
        expect(chips.textContent).not.toContain('Пользователь: bob');
        expect(navigate).not.toHaveBeenCalled();

        Array.from(drawer.querySelectorAll('button') as NodeListOf<HTMLButtonElement>)
            .find((button) => button.textContent?.trim() === 'Применить')
            ?.click();
        await fixture.whenStable();
        fixture.detectChanges();

        expect(navigate).toHaveBeenCalledWith([], {
            relativeTo: route,
            queryParams: { q: 'hello', sort: 'oldest', user: 'bob', page: null },
            queryParamsHandling: 'merge',
        });
        expect(fixture.nativeElement.querySelector('.app-filter-chips')?.textContent).toContain('Пользователь: bob');

        fixture.destroy();
    });

    it('discards drawer filter changes when closed', async () => {
        queryParams.next(convertToParamMap({ user: 'alice' }));
        const router = TestBed.inject(Router);
        const navigate = vi.spyOn(router, 'navigate').mockResolvedValue(true);
        const fixture = TestBed.createComponent(Gists);

        await fixture.whenStable();
        fixture.detectChanges();

        const open = fixture.nativeElement.querySelector('button[aria-label="Фильтры"]') as HTMLButtonElement;

        open.click();
        fixture.detectChanges();

        let drawer = fixture.nativeElement.querySelector('tui-drawer') as HTMLElement;
        const user = drawer.querySelector('input[placeholder="Точное имя"]') as HTMLInputElement;

        user.value = 'bob';
        user.dispatchEvent(new Event('input'));
        fixture.detectChanges();

        Array.from(drawer.querySelectorAll('button') as NodeListOf<HTMLButtonElement>)
            .find((button) => button.textContent?.trim() === 'Закрыть')
            ?.click();
        fixture.detectChanges();

        expect(navigate).not.toHaveBeenCalled();
        expect(fixture.nativeElement.querySelector('.app-filter-chips')?.textContent).toContain('Пользователь: alice');

        open.click();
        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();
        drawer = fixture.nativeElement.querySelector('tui-drawer') as HTMLElement;

        expect((drawer.querySelector('input[placeholder="Точное имя"]') as HTMLInputElement).value).toBe('alice');

        fixture.destroy();
    });

    it('clears only filters while keeping search and sort', async () => {
        queryParams.next(convertToParamMap({ q: 'hello', user: 'alice', sort: 'oldest' }));
        const router = TestBed.inject(Router);
        const navigate = vi.spyOn(router, 'navigate').mockResolvedValue(true);
        const fixture = TestBed.createComponent(Gists);

        await fixture.whenStable();
        fixture.detectChanges();

        (fixture.nativeElement.querySelector('button[aria-label="Фильтры"]') as HTMLButtonElement).click();
        fixture.detectChanges();

        const drawer = fixture.nativeElement.querySelector('tui-drawer') as HTMLElement;

        Array.from(drawer.querySelectorAll('button') as NodeListOf<HTMLButtonElement>)
            .find((button) => button.textContent?.trim() === 'Сбросить')
            ?.click();
        await fixture.whenStable();
        fixture.detectChanges();

        expect(navigate).toHaveBeenCalledWith([], {
            relativeTo: route,
            queryParams: { q: 'hello', sort: 'oldest', user: null, page: null },
            queryParamsHandling: 'merge',
        });
        expect(fixture.nativeElement.querySelector('.app-filter-chips')?.textContent).toContain('Поиск: hello');
        expect(fixture.nativeElement.querySelector('.app-filter-chips')?.textContent).not.toContain('Пользователь: alice');

        fixture.destroy();
    });

    it('shows the search chip and clears search without clearing filters', async () => {
        queryParams.next(convertToParamMap({ q: 'hello', user: 'alice' }));
        const router = TestBed.inject(Router);
        const navigate = vi.spyOn(router, 'navigate').mockResolvedValue(true);
        const fixture = TestBed.createComponent(Gists);

        await fixture.whenStable();
        fixture.detectChanges();

        expect(fixture.nativeElement.querySelector('.app-filter-chips')?.textContent).toContain('Поиск: hello');

        (fixture.nativeElement.querySelector('button[aria-label="Очистить поиск"]') as HTMLButtonElement).click();
        await fixture.whenStable();
        fixture.detectChanges();

        expect(navigate).toHaveBeenCalledWith([], {
            relativeTo: route,
            queryParams: { q: null, sort: null, user: 'alice', page: null },
            queryParamsHandling: 'merge',
        });
        expect(fixture.nativeElement.querySelector('.app-filter-chips')?.textContent).not.toContain('Поиск: hello');
        expect(fixture.nativeElement.querySelector('.app-filter-chips')?.textContent).toContain('Пользователь: alice');

        fixture.destroy();
    });
});
