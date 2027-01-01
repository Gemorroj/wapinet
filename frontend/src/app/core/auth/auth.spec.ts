import { TestBed } from '@angular/core/testing';

import { Api } from '../../api/generated/api';
import { Auth } from './auth';

describe('Auth', () => {
    const invoke = vi.fn();

    beforeEach(() => {
        invoke.mockReset();
        localStorage.clear();

        TestBed.configureTestingModule({
            providers: [{ provide: Api, useValue: { invoke } }],
        });
    });

    it('treats ROLE_ADMIN as an admin', async () => {
        invoke.mockResolvedValueOnce({
            token: 'token',
            user: { id: 1, username: 'admin', email: 'admin@example.com', roles: ['ROLE_ADMIN', 'ROLE_USER'] },
        });

        const auth = TestBed.inject(Auth);

        await auth.login('admin', 'secret');

        expect(auth.isAdmin()).toBe(true);
    });

    it('clears a stale session when loading the current user fails', async () => {
        localStorage.setItem('wapinet.api.token', 'stale-token');
        invoke.mockRejectedValueOnce(new Error('server unavailable'));

        const auth = TestBed.inject(Auth);

        await auth.loadMe();

        expect(auth.authenticated()).toBe(false);
        expect(auth.token()).toBeNull();
        expect(auth.user()).toBeNull();
    });

    it('does not treat a regular user as an admin', async () => {
        invoke.mockResolvedValueOnce({
            token: 'token',
            user: { id: 1, username: 'user', email: 'user@example.com', roles: ['ROLE_USER'] },
        });

        const auth = TestBed.inject(Auth);

        await auth.login('user', 'secret');

        expect(auth.isAdmin()).toBe(false);
    });
});
