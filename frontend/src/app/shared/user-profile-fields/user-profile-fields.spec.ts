import { TestBed } from '@angular/core/testing';
import { By } from '@angular/platform-browser';
import { provideTaiga } from '@taiga-ui/core';

import { AppConfigService } from '../../core/app-config';
import { Select } from '../select/select';
import { EMPTY_USER_PROFILE_FIELDS, UserProfileFields, UserProfileFieldsValue } from './user-profile-fields';

describe('UserProfileFields', () => {
    const appConfig = {
        load: vi.fn().mockResolvedValue({
            countries: [
                { code: 'BY', name: 'Беларусь' },
                { code: 'RU', name: 'Россия' },
            ],
            timezones: [
                { id: 'Europe/Minsk', name: 'Минск' },
                { id: 'Europe/Moscow', name: 'Москва' },
            ],
        }),
    };

    beforeEach(async () => {
        appConfig.load.mockClear();

        await TestBed.configureTestingModule({
            imports: [UserProfileFields],
            providers: [{ provide: AppConfigService, useValue: appConfig }, provideTaiga()],
        }).compileComponents();
    });

    async function render(value: Partial<UserProfileFieldsValue> = {}) {
        const fixture = TestBed.createComponent(UserProfileFields);

        fixture.componentRef.setInput('value', { ...EMPTY_USER_PROFILE_FIELDS, ...value });
        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        return fixture;
    }

    it('renders profile fields with options from config', async () => {
        const fixture = await render({
            sex: 'm',
            birthday: '1990-05-06',
            timezone: 'Europe/Minsk',
            country: 'BY',
            vk: 'id1',
            info: 'О себе',
        });
        const element = fixture.nativeElement as HTMLElement;

        expect(appConfig.load).toHaveBeenCalledTimes(1);
        expect((element.querySelector('input[name="sex"]') as HTMLInputElement).value).toBe('Мужской');
        expect((element.querySelector('input[name="birthday"]') as HTMLInputElement).value).toBe('1990-05-06');
        expect((element.querySelector('input[name="timezone"]') as HTMLInputElement).value).toBe('Минск');
        expect((element.querySelector('input[name="country"]') as HTMLInputElement).value).toBe('Беларусь');
        expect((element.querySelector('input[name="vk"]') as HTMLInputElement).value).toBe('id1');
        expect((element.querySelector('textarea[name="info"]') as HTMLTextAreaElement).value).toBe('О себе');
        expect(element.textContent).toContain('Часовой пояс');
        expect(element.textContent).toContain('О себе');
    });

    it('emits changed values', async () => {
        const fixture = await render();
        const changes = vi.fn();

        fixture.componentInstance.valueChange.subscribe(changes);

        const component = fixture.componentInstance as unknown as {
            patch(value: Partial<UserProfileFieldsValue>): void;
        };
        const sexSelect = fixture.debugElement.queryAll(By.directive(Select))[0].componentInstance as unknown as {
            select(option: { value: string; label: string }): void;
        };

        sexSelect.select({ value: 'f', label: 'Женский' });
        component.patch({ country: 'BY', vk: 'id2' });

        expect(changes).toHaveBeenNthCalledWith(1, { ...EMPTY_USER_PROFILE_FIELDS, sex: 'f' });
        expect(changes).toHaveBeenNthCalledWith(2, { ...EMPTY_USER_PROFILE_FIELDS, country: 'BY', vk: 'id2' });
    });
});
