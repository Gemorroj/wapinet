import { TestBed } from '@angular/core/testing';
import { ActivatedRoute, convertToParamMap, provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';
import { BehaviorSubject } from 'rxjs';

import { UserProfileResponse } from '../../../api/generated/models';
import { Auth } from '../../../core/auth/auth';
import { UsersApi } from '../../../core/api/users-api';
import { UserProfile } from './profile';

describe('UserProfile', () => {
    const profileData: UserProfileResponse = {
        id: 1,
        username: 'alice',
        email: 'alice@example.com',
        avatarUrl: 'https://gravatar.com/avatar/1',
        canEdit: true,
        counters: { files: 3, friends: 2, gists: 1, forumTopics: 4, forumPosts: 5 },
        createdAt: '2026-01-01T12:00:00+00:00',
        isFriend: false,
        isOnline: true,
        sex: 'm',
        birthday: '1990-05-06',
        country: 'RU',
        countryName: 'Россия',
        lastActivity: '2026-02-01T12:00:00+00:00',
        info: 'О себе',
        infoHtml: '<p>О себе</p>',
        vk: 'id1',
        vkProfile: { id: 1, name: 'Павел', photoUrl: 'https://vk.example/photo.jpg', isOnline: true },
    };

    const profile = vi.fn().mockResolvedValue(profileData);
    const addFriend = vi.fn().mockResolvedValue(undefined);
    const removeFriend = vi.fn().mockResolvedValue(undefined);
    const auth = { user: () => ({ username: 'alice' }) };
    const params = new BehaviorSubject(convertToParamMap({ username: 'alice' }));
    const route = { paramMap: params.asObservable() };

    beforeEach(async () => {
        params.next(convertToParamMap({ username: 'alice' }));
        profile.mockClear();
        profile.mockResolvedValue(profileData);

        await TestBed.configureTestingModule({
            imports: [UserProfile],
            providers: [
                { provide: UsersApi, useValue: { profile, addFriend, removeFriend } },
                { provide: Auth, useValue: auth },
                provideRouter([]),
                { provide: ActivatedRoute, useValue: route },
                provideTaiga(),
            ],
        }).compileComponents();
    });

    it('renders the profile details', async () => {
        const fixture = TestBed.createComponent(UserProfile);

        await fixture.whenStable();
        fixture.detectChanges();

        const text = fixture.nativeElement.textContent as string;

        expect(profile).toHaveBeenCalledWith('alice');
        expect(text).toContain('alice');
        expect(text).toContain('Мужской');
        expect(text).toContain('06.05.1990');
        expect(text).toContain('Россия');
        expect(text).toContain('alice@example.com');
        expect(fixture.nativeElement.querySelector('a[href^="mailto:"]')).toBeNull();
        expect(text).toContain('Файлы');
        expect(text).toContain('Блоги');
        expect(text).toContain('Форум');
        expect(text).toContain('Друзья');
        expect(text).toContain('Файлов: 3');
        expect(text).toContain('Записей: 1');
        expect(text).toContain('Тем: 4 · Сообщений: 5');
        expect(text).toContain('Друзей: 2');
        expect(fixture.nativeElement.querySelector('a[href="/forum?user=alice"]')).not.toBeNull();
        expect(fixture.nativeElement.querySelector('a[href="/gist?user=alice"]')).not.toBeNull();
        expect(text).toContain('На сайте с 01.01.2026');
        expect(text).toContain('Онлайн');
        expect(text).toContain('Аватар: Gravatar');
        expect(fixture.nativeElement.querySelector('a[href="https://gravatar.com/"]')).not.toBeNull();
        expect(text).toContain('ВКонтакте');
        expect(text).toContain('Павел');
        expect((fixture.nativeElement.querySelector('.profile__vk img') as HTMLImageElement).src).toContain('https://vk.example/photo.jpg');
        expect(text).toContain('Подписки');
        expect(text).toContain('Редактирование');
        expect(fixture.nativeElement.querySelectorAll('.online-badge').length).toBe(2);

        fixture.destroy();
    });

    it('omits empty fields from the meta line', async () => {
        profile.mockResolvedValueOnce({
            ...profileData,
            birthday: null,
            country: null,
            countryName: null,
            email: null,
            infoHtml: null,
            lastActivity: null,
            sex: null,
            vk: null,
            vkProfile: null,
        });

        const fixture = TestBed.createComponent(UserProfile);

        await fixture.whenStable();
        fixture.detectChanges();

        const text = fixture.nativeElement.textContent as string;

        expect(text).not.toContain('Не указан');
        expect(text).not.toContain('alice@example.com');
        expect(fixture.nativeElement.querySelector('.profile__vk')).toBeNull();

        fixture.destroy();
    });

    it('adds a friend from another profile', async () => {
        profile.mockResolvedValueOnce({ ...profileData, canEdit: false, isFriend: false });

        const fixture = TestBed.createComponent(UserProfile);

        await fixture.whenStable();
        fixture.detectChanges();

        const button = Array.from(fixture.nativeElement.querySelectorAll('button') as NodeListOf<HTMLButtonElement>).find((item) =>
            item.textContent?.includes('Добавить в друзья'),
        );

        button?.click();
        await fixture.whenStable();

        expect(addFriend).toHaveBeenCalledWith('alice');

        fixture.destroy();
    });
});
