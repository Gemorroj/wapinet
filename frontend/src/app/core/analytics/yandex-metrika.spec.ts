import { TestBed } from '@angular/core/testing';
import { NavigationEnd, Router } from '@angular/router';
import { Subject } from 'rxjs';

import { YandexMetrika } from './yandex-metrika';

describe('YandexMetrika', () => {
    let events: Subject<NavigationEnd>;
    let router: { events: Subject<NavigationEnd>; navigated: boolean; url: string };
    let ym: ReturnType<typeof vi.fn>;

    beforeEach(() => {
        events = new Subject<NavigationEnd>();
        router = { events, navigated: false, url: '/' };
        ym = vi.fn();
        vi.stubGlobal('ym', ym);

        TestBed.configureTestingModule({
            providers: [{ provide: Router, useValue: router }],
        });
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('reports the initial navigation and subsequent route changes', () => {
        const metrika = TestBed.inject(YandexMetrika);
        metrika.start();

        events.next(new NavigationEnd(1, '/', '/'));
        expect(ym).toHaveBeenCalledTimes(1);
        expect(ym).toHaveBeenCalledWith(26376855, 'hit', '/');

        events.next(new NavigationEnd(2, '/files?page=2#top', '/files?page=2#top'));
        expect(ym).toHaveBeenCalledTimes(2);
        expect(ym).toHaveBeenCalledWith(26376855, 'hit', '/files?page=2#top');

        metrika.ngOnDestroy();
    });

    it('reports the current page when started after the initial navigation', () => {
        router.navigated = true;
        router.url = '/news';

        const metrika = TestBed.inject(YandexMetrika);
        metrika.start();

        expect(ym).toHaveBeenCalledTimes(1);
        expect(ym).toHaveBeenCalledWith(26376855, 'hit', '/news');

        events.next(new NavigationEnd(1, '/files', '/files'));
        expect(ym).toHaveBeenCalledTimes(2);
        expect(ym).toHaveBeenCalledWith(26376855, 'hit', '/files');

        metrika.ngOnDestroy();
    });

    it('starts only once', () => {
        const metrika = TestBed.inject(YandexMetrika);
        metrika.start();
        metrika.start();

        events.next(new NavigationEnd(1, '/', '/'));
        events.next(new NavigationEnd(2, '/news', '/news'));

        expect(ym).toHaveBeenCalledTimes(2);

        metrika.ngOnDestroy();
    });

    it('ignores navigations when the counter script is unavailable', () => {
        vi.unstubAllGlobals();
        const metrika = TestBed.inject(YandexMetrika);
        metrika.start();

        expect(() => events.next(new NavigationEnd(1, '/', '/'))).not.toThrow();

        metrika.ngOnDestroy();
    });
});
