import { TestBed } from '@angular/core/testing';
import { ActivatedRoute, convertToParamMap, provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';
import { BehaviorSubject } from 'rxjs';

import { Auth } from '../../core/auth/auth';
import { FilesApi } from '../../core/api/files-api';
import { Files } from './files';

describe('Files', () => {
    const item = {
        id: 1,
        name: 'test.txt',
        description: 'Тестовый файл',
        size: 10,
        mimeType: 'text/plain',
        category: 'text',
        createdAt: '2026-01-01T00:00:00+00:00',
        user: null,
        hasPassword: false,
        hidden: false,
        url: '/static/file/test.txt',
        thumbnailUrl: null,
        meta: { width: 1920, height: 1080, duration: 125 },
    };

    const list = vi.fn().mockResolvedValue({ items: [item], total: 1, page: 1, perPage: 20 });
    let admin = false;
    let authenticated = false;
    const auth = {
        authenticated: () => authenticated,
        user: () => null,
        isAdmin: () => admin,
    };
    const params = new BehaviorSubject(convertToParamMap({}));
    const route = {
        queryParamMap: params.asObservable(),
        snapshot: {
            queryParamMap: convertToParamMap({}),
            data: {},
        },
    };

    beforeEach(async () => {
        admin = false;
        authenticated = false;
        list.mockClear();
        params.next(convertToParamMap({}));

        await TestBed.configureTestingModule({
            imports: [Files],
            providers: [
                { provide: FilesApi, useValue: { list } },
                { provide: Auth, useValue: auth },
                provideRouter([]),
                { provide: ActivatedRoute, useValue: route },
                provideTaiga(),
            ],
        }).compileComponents();
    });

    it('loads the file list on init', async () => {
        const fixture = TestBed.createComponent(Files);

        await fixture.whenStable();
        fixture.detectChanges();

        expect(list).toHaveBeenCalledWith({
            page: 1,
            perPage: 20,
            sort: 'newest',
            filter: {
                q: undefined,
                category: undefined,
                date: 'all',
                tag: undefined,
                user: undefined,
                hidden: undefined,
                mine: false,
            },
        });
        expect(fixture.nativeElement.textContent).toContain('test.txt');
        expect(fixture.nativeElement.textContent).toContain('Тестовый файл');
        expect(fixture.nativeElement.textContent).toContain('1920×1080');
        expect(fixture.nativeElement.textContent).toContain('2:05');
        expect(fixture.nativeElement.querySelector('.files__description')).not.toBeNull();
    });

    it('shows the current sort in the toolbar', async () => {
        params.next(convertToParamMap({ sort: 'views' }));

        const fixture = TestBed.createComponent(Files);

        await fixture.whenStable();
        fixture.detectChanges();

        expect(fixture.nativeElement.querySelector('button[aria-label="Сортировка: По просмотрам"]')).not.toBeNull();

        fixture.destroy();
    });

    it('loads the page from the query string', async () => {
        params.next(convertToParamMap({ page: '3' }));

        const fixture = TestBed.createComponent(Files);

        await fixture.whenStable();

        expect(list).toHaveBeenLastCalledWith(expect.objectContaining({ page: 3 }));
    });

    it('does not open the filters drawer for query filters', async () => {
        params.next(convertToParamMap({ category: 'video' }));

        const fixture = TestBed.createComponent(Files);

        await fixture.whenStable();
        fixture.detectChanges();

        expect(fixture.nativeElement.querySelector('tui-drawer')).toBeNull();
    });

    it('closes the filters drawer on escape', async () => {
        const fixture = TestBed.createComponent(Files);

        await fixture.whenStable();
        fixture.detectChanges();

        const button = fixture.nativeElement.querySelector('button[aria-label="Фильтры"]') as HTMLButtonElement;

        button.click();
        fixture.detectChanges();

        expect(fixture.nativeElement.querySelector('tui-drawer')).not.toBeNull();

        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
        fixture.detectChanges();

        expect(fixture.nativeElement.querySelector('tui-drawer')).toBeNull();
    });

    it('keeps file actions in the detail card only', async () => {
        admin = true;

        const fixture = TestBed.createComponent(Files);

        await fixture.whenStable();
        fixture.detectChanges();

        const row = fixture.nativeElement.querySelector('.app-list__row') as HTMLElement;

        expect(row.querySelector('a[href="/files/1"]')).not.toBeNull();
        expect(row.querySelector('.files__meta time')).not.toBeNull();
        expect(row.querySelector('a[href="/files/1/edit"]')).toBeNull();
        expect(row.querySelector('button[aria-label="Скачать"]')).toBeNull();
        expect(row.querySelector('button[aria-label="Опубликовать"]')).toBeNull();
        expect(row.querySelector('button[aria-label="Удалить"]')).toBeNull();
        expect(row.querySelector('app-action-menu')).toBeNull();

        fixture.destroy();
    });

    it('links the file author to their profile', async () => {
        list.mockResolvedValueOnce({
            items: [{ ...item, user: { id: 1, username: 'alice' } }],
            total: 1,
            page: 1,
            perPage: 20,
        });

        const fixture = TestBed.createComponent(Files);

        await fixture.whenStable();
        fixture.detectChanges();

        expect(fixture.nativeElement.querySelector('.app-list__row a[href="/user/profile/alice"]')).not.toBeNull();

        fixture.destroy();
    });

    it('shows active filters as removable chips', async () => {
        params.next(
            convertToParamMap({
                category: 'image',
                date: 'today',
                tag: 'wallpaper',
                user: 'alice',
                mine: '1',
            }),
        );

        const fixture = TestBed.createComponent(Files);

        await fixture.whenStable();
        fixture.detectChanges();

        const text = (fixture.nativeElement.querySelector('.app-filter-chips') as HTMLElement).textContent ?? '';

        expect(text).toContain('Изображения');
        expect(text).toContain('Сегодня');
        expect(text).toContain('#wallpaper');
        expect(text).toContain('Автор: alice');
        expect(text).toContain('Мои файлы');
        expect(fixture.nativeElement.querySelectorAll('.app-filter-chips button')).toHaveLength(5);

        fixture.destroy();
    });

    it('offers to reset filters when nothing is found', async () => {
        list.mockResolvedValueOnce({ items: [], total: 0, page: 1, perPage: 20 });
        params.next(convertToParamMap({ q: 'missing' }));

        const fixture = TestBed.createComponent(Files);

        await fixture.whenStable();
        fixture.detectChanges();

        const text = fixture.nativeElement.textContent as string;

        expect(text).toContain('Ничего не найдено.');
        expect(text).toContain('Сбросить фильтры');

        fixture.destroy();
    });

    it('shows the moderation counter to admins', async () => {
        admin = true;

        const fixture = TestBed.createComponent(Files);
        const component = fixture.componentInstance as unknown as { loadHiddenCount(): Promise<void> };

        await component.loadHiddenCount();
        fixture.detectChanges();

        expect(list).toHaveBeenCalledWith({ page: 1, perPage: 1, filter: { hidden: true } });
        expect(fixture.nativeElement.textContent).toContain('Файлов на модерации: 1');
        expect(fixture.nativeElement.textContent).not.toContain('Открыть скрытые');
    });
});
