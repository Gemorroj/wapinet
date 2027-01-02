import { Route, UrlSegment } from '@angular/router';

const NUMERIC_VALUE = /^\d+$/;

export function numericParamsGuard(...params: [string, ...string[]]): (route: Route, segments: UrlSegment[]) => boolean {
    const numericParams = new Set(params);

    return (route: Route, segments: UrlSegment[]): boolean => {
        const parts = (route.path ?? '').split('/');

        for (let index = 0; index < parts.length && index < segments.length; index++) {
            const part = parts[index];

            if (part.startsWith(':') && numericParams.has(part.slice(1)) && !NUMERIC_VALUE.test(segments[index].path)) {
                return false;
            }
        }

        return true;
    };
}
