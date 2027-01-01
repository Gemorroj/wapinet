import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { TuiButton, TuiLoader, TuiNotificationDirective } from '@taiga-ui/core';
import { TuiCardLarge } from '@taiga-ui/layout';

import { describeError } from '../../../core/api/problem-details';
import { UsersApi } from '../../../core/api/users-api';
import { Auth } from '../../../core/auth/auth';
import { Breadcrumb, Breadcrumbs } from '../../../shared/breadcrumbs/breadcrumbs';
import { EMPTY_USER_PROFILE_FIELDS, UserProfileFields, UserProfileFieldsValue } from '../../../shared/user-profile-fields/user-profile-fields';
import { AccountNav } from '../account-nav/account-nav';

@Component({
    imports: [AccountNav, Breadcrumbs, FormsModule, RouterLink, TuiButton, TuiCardLarge, TuiLoader, TuiNotificationDirective, UserProfileFields],
    selector: 'app-user-edit',
    styleUrl: './edit.css',
    templateUrl: './edit.html',
})
export class UserEdit implements OnInit {
    private readonly usersApi = inject(UsersApi);
    private readonly auth = inject(Auth);
    private readonly router = inject(Router);

    protected readonly breadcrumbs: Breadcrumb[] = [{ label: 'Главная', link: '/' }, { label: 'Профиль', link: '/user/profile' }, { label: 'Редактирование' }];
    protected readonly loading = signal(false);
    protected readonly saving = signal(false);
    protected readonly error = signal<string | null>(null);
    protected readonly loaded = signal(false);
    protected readonly username = signal('');
    protected readonly profile = signal<UserProfileFieldsValue>(EMPTY_USER_PROFILE_FIELDS);

    async ngOnInit(): Promise<void> {
        const user = this.auth.user();

        if (null === user) {
            this.error.set('Пользователь не найден.');

            return;
        }

        this.username.set(user.username);
        this.loading.set(true);

        try {
            const profile = await this.usersApi.profile(user.username);

            this.profile.set({
                sex: 'm' === profile.sex || 'f' === profile.sex ? profile.sex : '',
                birthday: profile.birthday ?? '',
                timezone: profile.timezone ?? '',
                country: profile.country ?? '',
                vk: profile.vk ?? '',
                info: profile.info ?? '',
            });
            this.loaded.set(true);
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.loading.set(false);
        }
    }

    protected async submit(): Promise<void> {
        if (!this.loaded()) {
            return;
        }

        const profile = this.profile();

        this.error.set(null);
        this.saving.set(true);

        try {
            await this.usersApi.updateProfile({
                sex: profile.sex || null,
                birthday: profile.birthday || null,
                timezone: profile.timezone || null,
                country: profile.country || null,
                vk: profile.vk || null,
                info: profile.info || null,
            });

            await this.router.navigate(['/user/profile', this.username()]);
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.saving.set(false);
        }
    }
}
