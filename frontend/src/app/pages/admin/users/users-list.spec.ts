import { TestBed } from '@angular/core/testing';
import { ActivatedRoute, Router, convertToParamMap, provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';
import { BehaviorSubject } from 'rxjs';

import { UsersApi } from '../../../core/api/users-api';
import { AdminUsersList } from './users-list';

describe('AdminUsersList', () => {
    const api = {
        adminList: vi.fn(),
        adminDelete: vi.fn(),
    };
    const queryParams = new BehaviorSubject(convertToParamMap({}));
    const route = { queryParamMap: queryParams.asObservable() };

    beforeEach(async () => {
        vi.resetAllMocks();
        queryParams.next(convertToParamMap({}));
        api.adminList.mockResolvedValue({
            items: [{ id: 1, username: 'admin', email: 'admin@example.com', admin: true, enabled: true, createdAt: '2026-01-01T10:00:00Z' }],
            total: 1,
            page: 1,
            perPage: 50,
        });

        await TestBed.configureTestingModule({
            imports: [AdminUsersList],
            providers: [{ provide: UsersApi, useValue: api }, provideRouter([]), { provide: ActivatedRoute, useValue: route }, provideTaiga()],
        }).compileComponents();
    });

    it('loads and renders users', async () => {
        const fixture = TestBed.createComponent(AdminUsersList);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        expect(api.adminList).toHaveBeenCalledWith({ q: null, page: 1 });
        const element = fixture.nativeElement as HTMLElement;

        expect(element.textContent).toContain('admin@example.com');
        expect(element.textContent).toContain('Админ');
        expect(element.querySelector('.app-list__row .app-row-actions__meta time')).not.toBeNull();

        const menu = element.querySelector('.app-list__row .app-row-actions__buttons app-action-menu > button') as HTMLButtonElement | null;

        expect(menu?.getAttribute('aria-label')).toBe('Действия с пользователем');

        const profile = element.querySelector('.app-list__row .app-row-actions__buttons a.app-row-actions__primary') as HTMLAnchorElement | null;

        expect(profile?.getAttribute('href')).toBe('/user/profile/admin');
        expect(profile?.target).toBe('_blank');
        expect(profile?.querySelector('.app-row-actions__label')?.textContent).toBe('Профиль');
    });

    it('reads search and page from the URL', async () => {
        queryParams.next(convertToParamMap({ q: 'bob', page: '2' }));

        const fixture = TestBed.createComponent(AdminUsersList);

        fixture.detectChanges();
        await fixture.whenStable();

        expect(api.adminList).toHaveBeenCalledWith({ q: 'bob', page: 2 });
    });

    it('clears the search from the toolbar', async () => {
        queryParams.next(convertToParamMap({ q: 'bob' }));
        const router = TestBed.inject(Router);
        const navigate = vi.spyOn(router, 'navigate').mockResolvedValue(true);
        const fixture = TestBed.createComponent(AdminUsersList);

        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        (fixture.nativeElement.querySelector('button[aria-label="Очистить поиск"]') as HTMLButtonElement).click();
        await fixture.whenStable();

        expect(navigate).toHaveBeenCalledWith([], {
            relativeTo: route,
            queryParams: { q: null, page: null },
            queryParamsHandling: 'merge',
        });

        fixture.destroy();
    });

    it('offers to reset the search when no users are found', async () => {
        api.adminList.mockResolvedValueOnce({ items: [], total: 0, page: 1, perPage: 50 });
        queryParams.next(convertToParamMap({ q: 'missing' }));

        const fixture = TestBed.createComponent(AdminUsersList);

        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const text = (fixture.nativeElement as HTMLElement).textContent as string;

        expect(text).toContain('Пользователи не найдены.');
        expect(text).toContain('Сбросить поиск');
    });
});
