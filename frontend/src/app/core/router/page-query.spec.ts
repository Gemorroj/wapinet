import { convertToParamMap } from '@angular/router';

import { readAdminReturnUrl, readBooleanQuery, readNonNegativeIntQuery, readOptionQuery, readPage, readPositiveIntQuery, readQueryString } from './page-query';

describe('page-query', () => {
    it('returns the first page for missing or invalid values', () => {
        expect(readPage(convertToParamMap({}))).toBe(1);
        expect(readPage(convertToParamMap({ page: '' }))).toBe(1);
        expect(readPage(convertToParamMap({ page: 'abc' }))).toBe(1);
        expect(readPage(convertToParamMap({ page: '0' }))).toBe(1);
    });

    it('parses a positive page number', () => {
        expect(readPage(convertToParamMap({ page: '3' }))).toBe(3);
        expect(readPage(convertToParamMap({ page: '4.9' }))).toBe(4);
    });

    it('reads trimmed strings, booleans and non-negative integers', () => {
        expect(readQueryString(convertToParamMap({ q: '  term ' }), 'q')).toBe('term');
        expect(readQueryString(convertToParamMap({}), 'q')).toBe('');
        expect(readBooleanQuery(convertToParamMap({ hidden: '1' }), 'hidden')).toBe(true);
        expect(readBooleanQuery(convertToParamMap({ hidden: '0' }), 'hidden')).toBe(false);
        expect(readBooleanQuery(convertToParamMap({ hidden: 'no' }), 'hidden')).toBeNull();
        expect(readNonNegativeIntQuery(convertToParamMap({ minSize: '10' }), 'minSize')).toBe(10);
        expect(readNonNegativeIntQuery(convertToParamMap({ minSize: '-1' }), 'minSize')).toBeNull();
        expect(readNonNegativeIntQuery(convertToParamMap({ minSize: '1.5' }), 'minSize')).toBeNull();
        expect(readPositiveIntQuery(convertToParamMap({ post: '10' }), 'post')).toBe(10);
        expect(readPositiveIntQuery(convertToParamMap({ post: '0' }), 'post')).toBeNull();
        expect(readPositiveIntQuery(convertToParamMap({}), 'post')).toBeNull();
        expect(readOptionQuery(convertToParamMap({ sort: 'views' }), 'sort', ['newest', 'views'] as const, 'newest')).toBe('views');
        expect(readOptionQuery(convertToParamMap({ sort: 'bad' }), 'sort', ['newest', 'views'] as const, 'newest')).toBe('newest');
    });

    it('only accepts internal admin return URLs', () => {
        expect(readAdminReturnUrl(convertToParamMap({ returnUrl: '/admin/files?page=2' }), '/admin/files')).toBe('/admin/files?page=2');
        expect(readAdminReturnUrl(convertToParamMap({ returnUrl: 'https://example.com' }), '/admin/files')).toBe('/admin/files');
        expect(readAdminReturnUrl(convertToParamMap({ returnUrl: '//evil.test/admin' }), '/admin/files')).toBe('/admin/files');
        expect(readAdminReturnUrl(convertToParamMap({ returnUrl: '/admin-panel' }), '/admin/files')).toBe('/admin/files');
    });
});
