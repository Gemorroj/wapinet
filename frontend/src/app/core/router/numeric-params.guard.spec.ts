import { Route, UrlSegment } from '@angular/router';

import { numericParamsGuard } from './numeric-params.guard';

const segments = (url: string): UrlSegment[] => url.split('/').map((path) => new UrlSegment(path, {}));
const guard = (pattern: string, url: string, ...params: [string, ...string[]]): boolean =>
    numericParamsGuard(...params)({ path: pattern } as Route, segments(url));

describe('numericParamsGuard', () => {
    it('allows numeric parameters', () => {
        expect(guard('files/:id', 'files/42', 'id')).toBe(true);
        expect(guard('files/:id/edit', 'files/42/edit', 'id')).toBe(true);
        expect(guard('forum/new/:forumId', 'forum/new/7', 'forumId')).toBe(true);
    });

    it('rejects non-numeric parameters', () => {
        expect(guard('files/:id', 'files/tags', 'id')).toBe(false);
        expect(guard('files/:id/edit', 'files/tags/edit', 'id')).toBe(false);
        expect(guard('files/:id', 'files/42abc', 'id')).toBe(false);
        expect(guard('forum/new/:forumId', 'forum/new/test', 'forumId')).toBe(false);
    });

    it('only validates explicitly passed parameters', () => {
        expect(guard('user/profile/:username', 'user/profile/alice', 'id')).toBe(true);
        expect(guard('files/:id/:slug', 'files/42/readme', 'id')).toBe(true);
        expect(guard('files/:id/:slug', 'files/tags/readme', 'id')).toBe(false);
    });
});
