import { HttpErrorResponse } from '@angular/common/http';
import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { By } from '@angular/platform-browser';
import { ActivatedRoute, ParamMap, convertToParamMap, provideRouter } from '@angular/router';
import { TuiRoot, provideTaiga, tuiHintOptionsProvider } from '@taiga-ui/core';
import { Subject, of } from 'rxjs';

import { FileResponse } from '../../../api/generated/models';
import { Auth } from '../../../core/auth/auth';
import { FilesApi } from '../../../core/api/files-api';
import { ActionMenu } from '../../../shared/action-menu/action-menu';
import { FileDetail } from './file-detail';

@Component({
    imports: [FileDetail, TuiRoot],
    template: `<tui-root><app-file-detail /></tui-root>`,
})
class TestHost {}

describe('FileDetail', () => {
    const file: FileResponse = {
        id: 1,
        name: 'video.mp4',
        description: 'Тестовое видео',
        descriptionHtml: '<p>Тестовое видео</p>',
        size: 1024,
        mimeType: 'video/mp4',
        category: 'video',
        createdAt: '2026-01-01T00:00:00+00:00',
        updatedAt: null,
        lastViewAt: null,
        countViews: 7,
        user: null,
        hasPassword: false,
        hidden: false,
        tags: [],
        meta: { width: 1920, height: 1080, duration: 125, make: 'Canon' },
        canEdit: false,
        canDelete: false,
        hash: 'abc123',
        links: {
            url: '/static/file/video.mp4',
            downloadUrl: '/api/files/1/download',
            thumbnailUrl: null,
            convertedUrl: null,
            convertedFormat: null,
        },
        navigation: {
            prevId: null,
            nextId: null,
        },
        content: {
            playableAudio: false,
            playableVideo: true,
            conversionPending: false,
            playlist: [],
            torrent: [],
            permissions: [],
        },
    };

    const show = vi.fn().mockResolvedValue(file);
    const archive = vi.fn().mockResolvedValue({ items: [] });
    const uploader = vi.fn().mockResolvedValue({
        ip: '8.8.8.8',
        browser: 'Firefox',
        insight: {
            ip: '8.8.8.8',
            kind: 'hosting',
            organization: 'Example Hosting',
            asn: 64500,
            ptr: 'host.example',
            reputation: { appears: false, torExit: true },
            geo: { country: 'Чехия', countryCode: 'CZ', city: 'Прага', inEuropeanUnion: true },
        },
    });
    let admin = false;

    beforeEach(async () => {
        show.mockResolvedValue(file);
        archive.mockResolvedValue({ items: [] });
        uploader.mockClear();
        admin = false;

        await TestBed.configureTestingModule({
            imports: [FileDetail, TestHost],
            providers: [
                provideRouter([]),
                provideTaiga(),
                tuiHintOptionsProvider({ showDelay: 0, hideDelay: 0 }),
                { provide: FilesApi, useValue: { show, archive, uploader } },
                { provide: Auth, useValue: { isAdmin: () => admin, user: () => null } },
                {
                    provide: ActivatedRoute,
                    useValue: {
                        paramMap: of(convertToParamMap({ id: '1' })),
                        snapshot: { paramMap: convertToParamMap({ id: '1' }) },
                    },
                },
            ],
        }).compileComponents();
    });

    it('renders human-readable metadata', async () => {
        const fixture = TestBed.createComponent(FileDetail);

        await fixture.whenStable();
        fixture.detectChanges();

        const text = fixture.nativeElement.textContent as string;

        expect(text).toContain('Разрешение');
        expect(text).toContain('1920×1080');
        expect(text).toContain('Длительность');
        expect(text).toContain('2:05');
        expect(text).toContain('Производитель');
        expect(text).toContain('Canon');
        expect(text).toContain('MD5');
        expect(text).toContain('Автор');
        expect(text).toContain('Аноним');
        expect(fixture.nativeElement.querySelectorAll('app-info-hint').length).toBeGreaterThan(0);
        expect(fixture.nativeElement.querySelector('app-info-hint button[aria-label="Данные о загрузившем"]')).toBeNull();
    });

    it('links the file author to their profile', async () => {
        show.mockResolvedValueOnce({ ...file, user: { id: 1, username: 'alice' } });

        const fixture = TestBed.createComponent(FileDetail);

        await fixture.whenStable();
        fixture.detectChanges();

        expect(fixture.nativeElement.querySelector('.file-detail__author a[href="/user/profile/alice"]')).not.toBeNull();

        fixture.destroy();
    });

    it('shows uploader details in a hint for administrators', async () => {
        admin = true;

        const fixture = TestBed.createComponent(TestHost);

        await fixture.whenStable();
        fixture.detectChanges();

        const hintButton = fixture.nativeElement.querySelector(
            '.file-detail__author app-info-hint button[aria-label="Данные о загрузившем"]',
        ) as HTMLButtonElement | null;

        expect(hintButton).not.toBeNull();

        const hint = hintButton?.closest('app-info-hint') as HTMLElement;
        const trigger = hint.querySelector('.info-hint__trigger') as HTMLElement;

        trigger.dispatchEvent(new MouseEvent('mouseenter'));
        await vi.waitFor(() => {
            fixture.detectChanges();
            expect(document.querySelector('tui-hint')?.textContent).toContain('8.8.8.8');
        });

        expect(uploader).toHaveBeenCalledWith(1);

        const info = document.querySelector('tui-hint') as HTMLElement;

        expect(info.textContent).not.toContain('Автор');
        expect(info.textContent).toContain('Firefox');
        expect(info.textContent).toContain('Хостинг');
        expect(info.textContent).toContain('Tor');
        expect(info.textContent).toContain('Example Hosting');
        expect(info.textContent).toContain('64500');
        expect(info.textContent).toContain('Страна');
        expect(info.textContent).toContain('Чехия (CZ)');
        expect(info.textContent).toContain('Город');
        expect(info.textContent).toContain('Прага');
        const uploaderFlag = info.querySelector('.file-detail__uploader-flag') as HTMLImageElement;

        expect(uploaderFlag.src).toContain('/flags/cz.svg');
        expect(getComputedStyle(uploaderFlag).display).toBe('inline-block');
        expect(info.querySelector('a[href*="query=8.8.8.8"]')).toBeTruthy();
        expect(info.querySelector('a[href*="query=host.example"]')).toBeTruthy();

        fixture.destroy();
    });

    it('renders android permissions', async () => {
        show.mockResolvedValue({
            ...file,
            name: 'app.apk',
            mimeType: 'application/vnd.android.package-archive',
            category: 'android',
            content: {
                ...file.content,
                permissions: [
                    { name: 'READ', description: 'Чтение файлов', danger: true, warning: false, cost: false },
                    { name: 'INTERNET', description: 'Доступ в интернет', danger: false, warning: false, cost: false },
                    { name: 'REQUEST_INSTALL_PACKAGES', description: '', danger: false, warning: false, cost: true },
                ],
            },
        });

        const fixture = TestBed.createComponent(FileDetail);

        await fixture.whenStable();
        fixture.detectChanges();

        const text = fixture.nativeElement.textContent as string;

        expect(text).toContain('Права доступа');
        expect(text).toContain('Чтение файлов');
        expect(text).toContain('REQUEST_INSTALL_PACKAGES');
        expect(text).toContain('Опасно');
        expect(text).toContain('Платно');
        expect(text).toContain('Остальные разрешения (1)');
        expect(fixture.nativeElement.querySelectorAll('.file-permissions__permission').length).toBe(2);

        const chips = fixture.nativeElement.querySelectorAll('.file-permissions__compact li') as NodeListOf<HTMLElement>;

        expect(chips.length).toBe(1);
        expect(chips[0].textContent).toContain('INTERNET');
        expect(chips[0].title).toBe('Доступ в интернет');
        expect((fixture.nativeElement.querySelector('.file-permissions__details') as HTMLDetailsElement).open).toBe(false);
    });

    it('puts file actions into the header menu', async () => {
        show.mockResolvedValue({ ...file, canEdit: true, canDelete: true });

        const fixture = TestBed.createComponent(FileDetail);

        await fixture.whenStable();
        fixture.detectChanges();

        const trigger = fixture.nativeElement.querySelector('.app-actions app-action-menu > button') as HTMLButtonElement;
        const menu = fixture.debugElement.query(By.directive(ActionMenu)).componentInstance as ActionMenu;

        expect(trigger.getAttribute('aria-label')).toBe('Действия с файлом');
        expect(menu.items().map((item) => item.label)).toEqual(['Редактировать', 'Удалить']);
        expect(menu.items()[0].link).toEqual(['/files', 1, 'edit']);

        const component = fixture.componentInstance as unknown as {
            onFileAction(action: string): void;
            pendingDelete: { (): boolean };
        };

        component.onFileAction('delete');

        expect(component.pendingDelete()).toBe(true);

        fixture.destroy();
    });

    it('links to the previous and next image', async () => {
        show.mockResolvedValue({
            ...file,
            name: 'photo.jpg',
            mimeType: 'image/jpeg',
            category: 'image',
            navigation: { prevId: 5, nextId: 6 },
        });

        const fixture = TestBed.createComponent(FileDetail);

        await fixture.whenStable();
        fixture.detectChanges();

        const links = Array.from(fixture.nativeElement.querySelectorAll('.app-actions a') as NodeListOf<HTMLAnchorElement>).map((link) =>
            link.getAttribute('href'),
        );

        expect(links).toContain('/files/5');
        expect(links).toContain('/files/6');
    });

    it('opens an image preview in the full-screen viewer', async () => {
        show.mockResolvedValue({
            ...file,
            name: 'photo.jpg',
            mimeType: 'image/jpeg',
            category: 'image',
            links: { ...file.links, thumbnailUrl: '/media/photo.jpg' },
        });

        const fixture = TestBed.createComponent(FileDetail);

        await fixture.whenStable();
        fixture.detectChanges();

        const link = fixture.nativeElement.querySelector('.file-detail__preview-link') as HTMLAnchorElement;

        expect(link).not.toBeNull();
        expect(link.getAttribute('href')).toBe('/files/swiper/1');
        expect(fixture.nativeElement.textContent).not.toContain('Слайд');
    });

    it('renders playlist tracks', async () => {
        show.mockResolvedValue({
            ...file,
            name: 'playlist.m3u',
            mimeType: 'audio/x-mpegurl',
            category: 'playlist',
            links: {
                ...file.links,
                url: '/static/file/playlist.m3u',
            },
            content: {
                ...file.content,
                playableVideo: false,
                playlist: [
                    { title: 'Artist - Song', path: 'http://example.com/song.mp3' },
                    { title: 'http://example.com/other.mp3', path: 'http://example.com/other.mp3' },
                ],
            },
        });

        const fixture = TestBed.createComponent(FileDetail);

        await fixture.whenStable();
        fixture.detectChanges();

        const text = fixture.nativeElement.textContent as string;

        expect(text).toContain('Содержимое плейлиста');
        expect(text).toContain('Artist - Song');
        expect(text).toContain('http://example.com/song.mp3');
        expect(text).not.toContain('Не удалось прочитать плейлист');
    });

    it('tells the user that the file is being converted and refreshes it', async () => {
        const intervals: Array<() => void> = [];
        const setIntervalSpy = vi.spyOn(globalThis, 'setInterval').mockImplementation(((callback: () => void) => {
            intervals.push(callback);

            return 0 as unknown as ReturnType<typeof setInterval>;
        }) as typeof setInterval);

        try {
            show.mockClear();
            show.mockResolvedValue({
                ...file,
                content: { ...file.content, playableVideo: false, conversionPending: true },
            });

            const fixture = TestBed.createComponent(FileDetail);

            await fixture.whenStable();
            fixture.detectChanges();

            expect(fixture.nativeElement.textContent).toContain('Файл конвертируется в MP4');
            expect(intervals.length).toBeGreaterThan(0);

            show.mockResolvedValue({
                ...file,
                content: { ...file.content, conversionPending: false },
            });

            intervals.at(-1)?.();
            await fixture.whenStable();
            fixture.detectChanges();

            expect(show).toHaveBeenCalledTimes(2);
            expect(fixture.nativeElement.textContent).not.toContain('Файл конвертируется');

            fixture.destroy();
        } finally {
            setIntervalSpy.mockRestore();
        }
    });

    it('reloads the file when navigating between neighbours', async () => {
        const params = new Subject<ParamMap>();

        TestBed.overrideProvider(ActivatedRoute, {
            useValue: {
                paramMap: params.asObservable(),
                snapshot: { paramMap: convertToParamMap({ id: '1' }) },
            },
        });

        show.mockClear();
        show.mockResolvedValue(file);

        const fixture = TestBed.createComponent(FileDetail);

        params.next(convertToParamMap({ id: '1' }));
        await fixture.whenStable();

        show.mockResolvedValue({ ...file, id: 2, name: 'second.png' });
        params.next(convertToParamMap({ id: '2' }));
        await fixture.whenStable();
        fixture.detectChanges();

        expect(show).toHaveBeenLastCalledWith(2);
        expect(fixture.nativeElement.textContent).toContain('second.png');
    });

    it('ignores a stale response after navigating to another file', async () => {
        const params = new Subject<ParamMap>();

        TestBed.overrideProvider(ActivatedRoute, {
            useValue: {
                paramMap: params.asObservable(),
                snapshot: { paramMap: convertToParamMap({ id: '1' }) },
            },
        });

        let resolveFirst: ((value: FileResponse) => void) | undefined;
        let resolveSecond: ((value: FileResponse) => void) | undefined;
        const first = new Promise<FileResponse>((resolve) => {
            resolveFirst = resolve;
        });
        const second = new Promise<FileResponse>((resolve) => {
            resolveSecond = resolve;
        });

        show.mockReset();
        show.mockReturnValueOnce(first).mockReturnValueOnce(second);

        const fixture = TestBed.createComponent(FileDetail);

        fixture.detectChanges();
        params.next(convertToParamMap({ id: '1' }));
        await Promise.resolve();
        params.next(convertToParamMap({ id: '2' }));
        resolveSecond?.({ ...file, id: 2, name: 'second.png' });
        await fixture.whenStable();
        fixture.detectChanges();

        expect(fixture.nativeElement.textContent).toContain('second.png');

        resolveFirst?.({ ...file, id: 1, name: 'first.png' });
        await fixture.whenStable();
        fixture.detectChanges();

        expect(fixture.nativeElement.textContent).toContain('second.png');
        expect(fixture.nativeElement.textContent).not.toContain('first.png');
        expect(show).toHaveBeenCalledTimes(2);

        fixture.destroy();
    });

    it('loads archive entries after unlocking a password-protected archive', async () => {
        const archiveFile: FileResponse = {
            ...file,
            name: 'archive.zip',
            mimeType: 'application/zip',
            category: 'archive',
            hasPassword: true,
            links: { ...file.links, url: '/static/file/archive.zip' },
            content: { ...file.content, playableVideo: false },
        };
        show.mockReset();
        show.mockRejectedValueOnce(new HttpErrorResponse({ status: 403 }));
        show.mockResolvedValueOnce(archiveFile);
        archive.mockResolvedValue({ items: [{ path: 'readme.txt', size: 10, isDirectory: false, isEncrypted: false }] });

        const fixture = TestBed.createComponent(FileDetail);

        await fixture.whenStable();
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            password: { set(value: string): void };
            unlock(): Promise<void>;
        };
        component.password.set('secret');
        await component.unlock();
        fixture.detectChanges();

        expect(archive).toHaveBeenCalledWith(1, undefined);
        expect(fixture.nativeElement.textContent).toContain('readme.txt');
        fixture.destroy();
    });

    it('renders torrent entries', async () => {
        show.mockResolvedValue({
            ...file,
            name: 'data.torrent',
            mimeType: 'application/x-bittorrent',
            category: 'torrent',
            links: {
                ...file.links,
                url: '/static/file/data.torrent',
            },
            content: {
                ...file.content,
                playableVideo: false,
                torrent: [{ path: 'video/movie.mkv', size: 10240 }],
            },
        });

        const fixture = TestBed.createComponent(FileDetail);

        await fixture.whenStable();
        fixture.detectChanges();

        const text = fixture.nativeElement.textContent as string;

        expect(text).toContain('Содержимое торрента');
        expect(text).toContain('video/movie.mkv');
        expect(text).toContain('10 КБ');
        expect(text).not.toContain('Не удалось прочитать торрент');
    });

    it('renders archive entries as a tree with a summary', async () => {
        show.mockResolvedValue({
            ...file,
            name: 'archive.zip',
            mimeType: 'application/zip',
            category: 'archive',
            links: {
                ...file.links,
                url: '/static/file/archive.zip',
            },
            content: {
                ...file.content,
                playableVideo: false,
            },
        });
        archive.mockResolvedValue({
            items: [
                { path: 'docs', size: 0, isDirectory: true, isEncrypted: false },
                { path: 'docs/guide.pdf', size: 601, isDirectory: false, isEncrypted: false },
                { path: 'readme.txt', size: 81, isDirectory: false, isEncrypted: false },
            ],
        });

        const fixture = TestBed.createComponent(FileDetail);

        await fixture.whenStable();
        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const text = fixture.nativeElement.textContent as string;

        expect(archive).toHaveBeenCalledWith(1, undefined);
        expect(text).toContain('Содержимое архива');
        expect(text).toContain('2 файла');
        expect(text).toContain('1 папка');
        expect(text).toContain('docs');
        expect(text).toContain('guide.pdf');
        expect(text).toContain('readme.txt');
        expect(fixture.nativeElement.querySelectorAll('.archive-list__row').length).toBe(3);
    });
});
