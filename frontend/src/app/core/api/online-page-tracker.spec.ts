import { TestBed } from '@angular/core/testing';
import { NavigationEnd, Router } from '@angular/router';
import { Subject } from 'rxjs';

import { API_URL } from './api-url';
import { OnlinePageTracker } from './online-page-tracker';

describe('OnlinePageTracker', () => {
    let events: Subject<NavigationEnd>;
    let router: { events: Subject<NavigationEnd>; navigated: boolean; url: string };
    let sendBeacon: ReturnType<typeof vi.fn>;
    let hidden: boolean;

    beforeEach(() => {
        events = new Subject<NavigationEnd>();
        router = { events, navigated: false, url: '/' };
        sendBeacon = vi.fn().mockReturnValue(true);
        hidden = false;
        vi.stubGlobal('navigator', { ...window.navigator, sendBeacon });
        Object.defineProperty(document, 'hidden', { configurable: true, get: () => hidden });

        TestBed.configureTestingModule({
            providers: [
                { provide: API_URL, useValue: '/api' },
                { provide: Router, useValue: router },
            ],
        });
    });

    afterEach(() => {
        Reflect.deleteProperty(document, 'hidden');
        vi.unstubAllGlobals();
    });

    it('reports the route path on navigation', async () => {
        const tracker = TestBed.inject(OnlinePageTracker);
        tracker.start();

        events.next(new NavigationEnd(1, '/files?page=2#top', '/files?page=2#top'));

        expect(sendBeacon).toHaveBeenCalledTimes(1);
        expect(sendBeacon.mock.calls[0][0]).toBe('/api/online/visit');
        await expect(beaconPayload(sendBeacon.mock.calls[0][1])).resolves.toEqual({ path: '/files' });

        events.next(new NavigationEnd(2, '/', '/'));
        expect(sendBeacon).toHaveBeenCalledTimes(2);
        await expect(beaconPayload(sendBeacon.mock.calls[1][1])).resolves.toEqual({ path: '/' });

        tracker.ngOnDestroy();
    });

    it('reports the current page when started after navigation', async () => {
        router.navigated = true;
        router.url = '/gist?tag=php';

        const tracker = TestBed.inject(OnlinePageTracker);
        tracker.start();

        expect(sendBeacon).toHaveBeenCalledTimes(1);
        await expect(beaconPayload(sendBeacon.mock.calls[0][1])).resolves.toEqual({ path: '/gist' });

        tracker.ngOnDestroy();
    });

    it('truncates long paths by code points', async () => {
        router.navigated = true;
        router.url = `/${'a'.repeat(253)}😀tail`;

        const tracker = TestBed.inject(OnlinePageTracker);
        tracker.start();

        await expect(beaconPayload(sendBeacon.mock.calls[0][1])).resolves.toEqual({ path: `/${'a'.repeat(253)}😀` });

        tracker.ngOnDestroy();
    });

    it('starts only once', () => {
        const tracker = TestBed.inject(OnlinePageTracker);
        tracker.start();
        tracker.start();

        events.next(new NavigationEnd(1, '/news', '/news'));

        expect(sendBeacon).toHaveBeenCalledTimes(1);

        tracker.ngOnDestroy();
    });

    it('skips reports while hidden and reports when the page becomes visible', () => {
        hidden = true;
        const tracker = TestBed.inject(OnlinePageTracker);
        tracker.start();

        events.next(new NavigationEnd(1, '/files', '/files'));
        expect(sendBeacon).not.toHaveBeenCalled();

        hidden = false;
        document.dispatchEvent(new Event('visibilitychange'));
        expect(sendBeacon).toHaveBeenCalledTimes(1);
        expect(sendBeacon.mock.calls[0][0]).toBe('/api/online/visit');

        tracker.ngOnDestroy();
        document.dispatchEvent(new Event('visibilitychange'));
        expect(sendBeacon).toHaveBeenCalledTimes(1);
    });

    it('sends a periodic heartbeat for the current page', () => {
        const intervalSpy = vi.spyOn(globalThis, 'setInterval');
        const tracker = TestBed.inject(OnlinePageTracker);
        tracker.start();

        const interval = intervalSpy.mock.calls.find(([, delay]) => delay === 60_000);
        expect(interval).toBeDefined();

        router.url = '/files';
        (interval![0] as () => void)();

        expect(sendBeacon).toHaveBeenCalledTimes(1);
        expect(sendBeacon.mock.calls[0][0]).toBe('/api/online/visit');

        tracker.ngOnDestroy();
        intervalSpy.mockRestore();
    });
});

async function beaconPayload(body: Blob): Promise<unknown> {
    return JSON.parse(await body.text());
}
