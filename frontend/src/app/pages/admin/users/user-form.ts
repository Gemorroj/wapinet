import { DatePipe, LowerCasePipe } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { TuiButton, TuiCheckbox, TuiInput, TuiLoader, TuiNotificationDirective, TuiTextfield } from '@taiga-ui/core';
import { TuiCardLarge } from '@taiga-ui/layout';

import { UsersApi } from '../../../core/api/users-api';
import { describeError } from '../../../core/api/problem-details';
import { readAdminReturnUrl } from '../../../core/router/page-query';
import { Breadcrumb, Breadcrumbs } from '../../../shared/breadcrumbs/breadcrumbs';
import { PasswordInput } from '../../../shared/password-input/password-input';
import { RelativeDatePipe } from '../../../shared/relative-date/relative-date.pipe';
import { EMPTY_USER_PROFILE_FIELDS, UserProfileFields, UserProfileFieldsValue } from '../../../shared/user-profile-fields/user-profile-fields';

@Component({
    imports: [
        Breadcrumbs,
        DatePipe,
        FormsModule,
        LowerCasePipe,
        PasswordInput,
        RelativeDatePipe,
        RouterLink,
        TuiButton,
        TuiCardLarge,
        TuiCheckbox,
        TuiInput,
        TuiLoader,
        TuiNotificationDirective,
        TuiTextfield,
        UserProfileFields,
    ],
    selector: 'app-admin-user-form',
    styleUrl: './user-form.css',
    templateUrl: './user-form.html',
})
export class AdminUserForm implements OnInit {
    private readonly usersApi = inject(UsersApi);
    private readonly route = inject(ActivatedRoute);
    private readonly router = inject(Router);

    protected readonly breadcrumbs: Breadcrumb[] = [
        { label: 'Главная', link: '/' },
        { label: 'Админка', link: '/admin' },
        { label: 'Пользователи', link: '/admin/users' },
        { label: 'Редактирование' },
    ];
    protected readonly userId = signal<number | null>(null);
    protected readonly username = signal('');
    protected readonly email = signal('');
    protected readonly newPassword = signal('');
    protected readonly enabled = signal(true);
    protected readonly admin = signal(false);
    protected readonly profile = signal<UserProfileFieldsValue>(EMPTY_USER_PROFILE_FIELDS);
    protected readonly createdAt = signal<string | null>(null);
    protected readonly lastActivity = signal<string | null>(null);
    protected readonly loading = signal(true);
    protected readonly loaded = signal(false);
    protected readonly saving = signal(false);
    protected readonly error = signal<string | null>(null);
    protected readonly returnUrl = signal('/admin/users');

    async ngOnInit(): Promise<void> {
        this.returnUrl.set(readAdminReturnUrl(this.route.snapshot.queryParamMap, '/admin/users'));
        const id = Number(this.route.snapshot.paramMap.get('id'));

        if (!Number.isInteger(id) || id <= 0) {
            this.loading.set(false);
            this.error.set('Пользователь не найден.');
            return;
        }

        this.userId.set(id);

        try {
            const user = await this.usersApi.adminShow(id);

            this.username.set(user.username);
            this.email.set(user.email);
            this.enabled.set(user.enabled);
            this.admin.set(user.admin);
            this.profile.set({
                sex: 'm' === user.sex || 'f' === user.sex ? user.sex : '',
                birthday: user.birthday ?? '',
                timezone: user.timezone ?? '',
                country: user.country ?? '',
                vk: user.vk ?? '',
                info: user.info ?? '',
            });
            this.createdAt.set(user.createdAt);
            this.lastActivity.set(user.lastActivity ?? null);
            this.loaded.set(true);
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.loading.set(false);
        }
    }

    protected async save(): Promise<void> {
        const id = this.userId();
        const username = this.username().trim();
        const email = this.email().trim();
        const password = this.newPassword();
        const profile = this.profile();

        if (!this.loaded() || null === id) {
            return;
        }

        if ('' === username) {
            this.error.set('Укажите логин.');
            return;
        }

        if ('' === email) {
            this.error.set('Укажите email.');
            return;
        }

        this.saving.set(true);
        this.error.set(null);

        try {
            await this.usersApi.adminUpdate(id, {
                username,
                email,
                password: '' === password ? null : password,
                enabled: this.enabled(),
                admin: this.admin(),
                sex: profile.sex || null,
                birthday: profile.birthday.trim() || null,
                timezone: profile.timezone || null,
                country: profile.country || null,
                vk: profile.vk.trim() || null,
                info: profile.info.trim() || null,
            });
            await this.router.navigateByUrl(this.returnUrl());
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.saving.set(false);
        }
    }
}
