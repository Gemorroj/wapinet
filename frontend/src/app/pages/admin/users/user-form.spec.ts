import { TestBed } from '@angular/core/testing';
import { ActivatedRoute, convertToParamMap, provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';

import { AppConfigService } from '../../../core/app-config';
import { UsersApi } from '../../../core/api/users-api';
import { EMPTY_USER_PROFILE_FIELDS, UserProfileFieldsValue } from '../../../shared/user-profile-fields/user-profile-fields';
import { AdminUserForm } from './user-form';

describe('AdminUserForm', () => {
    const api = {
        adminShow: vi.fn(),
        adminUpdate: vi.fn(),
    };

    beforeEach(async () => {
        vi.resetAllMocks();
        api.adminShow.mockResolvedValue({
            id: 1,
            username: 'bob',
            email: 'bob@example.com',
            admin: false,
            enabled: true,
            sex: null,
            birthday: null,
            info: null,
            timezone: null,
            country: null,
            vk: null,
            createdAt: '2026-01-01T00:00:00Z',
            lastActivity: null,
        });
        api.adminUpdate.mockResolvedValue({});

        await TestBed.configureTestingModule({
            imports: [AdminUserForm],
            providers: [
                { provide: UsersApi, useValue: api },
                {
                    provide: AppConfigService,
                    useValue: {
                        load: vi.fn().mockResolvedValue({
                            countries: [{ code: 'BY', name: 'Беларусь' }],
                            timezones: [{ id: 'Europe/Minsk', name: 'Минск' }],
                        }),
                    },
                },
                provideRouter([]),
                { provide: ActivatedRoute, useValue: { snapshot: { paramMap: convertToParamMap({ id: '1' }), queryParamMap: convertToParamMap({}) } } },
                provideTaiga(),
            ],
        }).compileComponents();
    });

    it('hides the form when the user cannot be loaded', async () => {
        api.adminShow.mockRejectedValueOnce(new Error('not found'));

        const fixture = TestBed.createComponent(AdminUserForm);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        expect((fixture.nativeElement as HTMLElement).textContent).toContain('not found');
        expect(fixture.nativeElement.querySelector('form')).toBeNull();
    });

    it('loads and updates a user', async () => {
        const fixture = TestBed.createComponent(AdminUserForm);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        expect((fixture.nativeElement as HTMLElement).textContent).toContain('На сайте с 01.01.2026');
        expect((fixture.nativeElement as HTMLElement).textContent).toContain('ещё не заходил(а)');

        const component = fixture.componentInstance as unknown as {
            admin: { set(value: boolean): void };
            profile: { set(value: UserProfileFieldsValue): void };
            save(): Promise<void>;
        };

        component.admin.set(true);
        component.profile.set({ ...EMPTY_USER_PROFILE_FIELDS, birthday: '1990-01-02', country: 'BY', vk: 'id123456789' });
        await component.save();

        expect(api.adminUpdate).toHaveBeenCalledWith(1, {
            username: 'bob',
            email: 'bob@example.com',
            password: null,
            enabled: true,
            admin: true,
            sex: null,
            birthday: '1990-01-02',
            timezone: null,
            country: 'BY',
            vk: 'id123456789',
            info: null,
        });
    });

    it('sends a new password when it is filled', async () => {
        const fixture = TestBed.createComponent(AdminUserForm);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            newPassword: { set(value: string): void };
            save(): Promise<void>;
        };

        component.newPassword.set('new-secret');
        await component.save();

        expect(api.adminUpdate).toHaveBeenCalledWith(
            1,
            expect.objectContaining({
                password: 'new-secret',
            }),
        );
    });
});
