import { CanMatchFn, Route, UrlSegment } from '@angular/router';

import { routes } from './app.routes';

function flattenRoutes(items: readonly Route[]): Route[] {
    return items.flatMap((item) => [item, ...(item.children ? flattenRoutes(item.children) : [])]);
}

describe('routes', () => {
    it('guards numeric id parameters', () => {
        const idRoutes = flattenRoutes(routes).filter((route) => /(^|\/):[^/]*id(?=\/|$)/i.test(route.path ?? ''));

        expect(idRoutes.length).toBeGreaterThanOrEqual(12);

        for (const route of idRoutes) {
            const guard = route.canMatch?.[0] as CanMatchFn | undefined;

            expect(typeof guard, route.path).toBe('function');

            if (typeof guard !== 'function') {
                continue;
            }

            const parts = (route.path ?? '').split('/');
            const withNumeric = parts.map((part) => new UrlSegment(part.startsWith(':') ? '42' : part, {}));
            const withText = parts.map((part) => new UrlSegment(part.startsWith(':') ? 'text' : part, {}));

            expect(guard(route, withNumeric, {} as never), `${route.path} accepts numeric parameter`).toBe(true);
            expect(guard(route, withText, {} as never), `${route.path} rejects non-numeric parameter`).toBe(false);
        }
    });
});
