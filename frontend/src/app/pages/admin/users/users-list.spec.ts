import { TestBed } from '@angular/core/testing';
import { ActivatedRoute, convertToParamMap, provideRouter } from '@angular/router';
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
        expect((fixture.nativeElement as HTMLElement).textContent).toContain('admin@example.com');
        expect((fixture.nativeElement as HTMLElement).textContent).toContain('Админ');
    });

    it('reads search and page from the URL', async () => {
        queryParams.next(convertToParamMap({ q: 'bob', page: '2' }));

        const fixture = TestBed.createComponent(AdminUsersList);

        fixture.detectChanges();
        await fixture.whenStable();

        expect(api.adminList).toHaveBeenCalledWith({ q: 'bob', page: 2 });
    });
});
