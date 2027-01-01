import { ParamMap } from '@angular/router';

/**
 * Reads the 1-based page number from the query string. A missing, invalid or
 * out-of-range value falls back to the first page.
 */
export function readPage(params: ParamMap): number {
    const page = Number(params.get('page') ?? 1);

    return Number.isFinite(page) && page >= 1 ? Math.floor(page) : 1;
}

export function readQueryString(params: ParamMap, name: string): string {
    return (params.get(name) ?? '').trim();
}

export function readBooleanQuery(params: ParamMap, name: string): boolean | null {
    const value = params.get(name);

    if ('1' === value || 'true' === value) {
        return true;
    }

    if ('0' === value || 'false' === value) {
        return false;
    }

    return null;
}

export function readNonNegativeIntQuery(params: ParamMap, name: string): number | null {
    const value = params.get(name);

    if (null === value || '' === value.trim()) {
        return null;
    }

    const parsed = Number(value);

    return Number.isInteger(parsed) && parsed >= 0 ? parsed : null;
}

export function readPositiveIntQuery(params: ParamMap, name: string): number | null {
    const value = readNonNegativeIntQuery(params, name);

    return null !== value && value > 0 ? value : null;
}

export function readOptionQuery<T extends string>(params: ParamMap, name: string, options: readonly T[], fallback: T): T {
    const value = params.get(name);

    return null !== value && options.includes(value as T) ? (value as T) : fallback;
}

export function readAdminReturnUrl(params: ParamMap, fallback: string): string {
    const returnUrl = params.get('returnUrl');

    return null !== returnUrl && /^\/admin(?:[/?#]|$)/.test(returnUrl) ? returnUrl : fallback;
}
