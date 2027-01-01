import { TestBed } from '@angular/core/testing';
import { ActivatedRoute, convertToParamMap, provideRouter } from '@angular/router';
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
        expect(text).toContain('Сбросить фильтры');

        fixture.destroy();
    });
});
