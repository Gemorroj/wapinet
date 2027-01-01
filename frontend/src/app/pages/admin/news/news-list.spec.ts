import { TestBed } from '@angular/core/testing';
import { ActivatedRoute, convertToParamMap, provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';
import { BehaviorSubject } from 'rxjs';

import { NewsApi } from '../../../core/api/news-api';
import { AdminNewsList } from './news-list';

describe('AdminNewsList', () => {
    const api = {
        list: vi.fn(),
        delete: vi.fn(),
    };
    const queryParams = new BehaviorSubject(convertToParamMap({}));
    const route = { queryParamMap: queryParams.asObservable() };

    beforeEach(async () => {
        vi.resetAllMocks();
        queryParams.next(convertToParamMap({}));
        api.list.mockResolvedValue({
            items: [{ id: 1, subject: 'Новость', createdAt: '2026-01-01T10:00:00Z', updatedAt: null }],
            total: 1,
            page: 1,
            perPage: 10,
        });
        api.delete.mockResolvedValue(undefined);

        await TestBed.configureTestingModule({
            imports: [AdminNewsList],
            providers: [{ provide: NewsApi, useValue: api }, provideRouter([]), { provide: ActivatedRoute, useValue: route }, provideTaiga()],
        }).compileComponents();
    });

    it('loads and renders news', async () => {
        const fixture = TestBed.createComponent(AdminNewsList);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const element = fixture.nativeElement as HTMLElement;

        expect(api.list).toHaveBeenCalledWith(1);
        expect(element.textContent).toContain('Новость');
        expect(element.querySelector('.app-list__row .app-row-actions__meta time')).not.toBeNull();

        const menu = element.querySelector('.app-list__row .app-row-actions__buttons app-action-menu > button') as HTMLButtonElement | null;

        expect(menu?.getAttribute('aria-label')).toBe('Действия с новостью');

        const open = element.querySelector('.app-list__row .app-row-actions__buttons a.app-row-actions__primary') as HTMLAnchorElement | null;

        expect(open?.querySelector('.app-row-actions__label')?.textContent).toBe('На сайте');
    });

    it('reads the page from the URL and deletes a news item', async () => {
        queryParams.next(convertToParamMap({ page: '2' }));

        const fixture = TestBed.createComponent(AdminNewsList);

        fixture.detectChanges();
        await fixture.whenStable();

        expect(api.list).toHaveBeenCalledWith(2);

        const component = fixture.componentInstance as unknown as { remove(id: number): Promise<void> };

        api.list.mockResolvedValueOnce({ items: [], total: 0, page: 2, perPage: 10 });
        await component.remove(1);

        expect(api.delete).toHaveBeenCalledWith(1);
    });
});
