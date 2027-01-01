import { DatePipe, LowerCasePipe } from '@angular/common';
import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { TuiButton, TuiCell, TuiIcon, TuiLoader, TuiNotificationDirective, TuiTitle } from '@taiga-ui/core';
import { TuiCardLarge } from '@taiga-ui/layout';

import { UserProfileResponse } from '../../../api/generated/models';
import { Auth } from '../../../core/auth/auth';
import { countryFlagUrl } from '../../../core/browser/country-flag';
import { describeError } from '../../../core/api/problem-details';
import { UsersApi } from '../../../core/api/users-api';
import { AccountNav } from '../account-nav/account-nav';
import { Breadcrumb, Breadcrumbs } from '../../../shared/breadcrumbs/breadcrumbs';
import { CodeHighlightDirective } from '../../../shared/code-highlight/code-highlight.directive';
import { FormatNumberPipe } from '../../../shared/format-number/format-number.pipe';
import { RelativeDatePipe } from '../../../shared/relative-date/relative-date.pipe';
import { UserAvatar } from '../../../shared/user-avatar/user-avatar';

@Component({
    imports: [
        AccountNav,
        Breadcrumbs,
        CodeHighlightDirective,
        DatePipe,
        FormatNumberPipe,
        LowerCasePipe,
        RelativeDatePipe,
        RouterLink,
        TuiButton,
        TuiCardLarge,
        TuiCell,
        TuiIcon,
        TuiLoader,
        TuiNotificationDirective,
        TuiTitle,
        UserAvatar,
    ],
    selector: 'app-user-profile',
    styleUrl: './profile.css',
    templateUrl: './profile.html',
})
export class UserProfile implements OnInit {
    private readonly usersApi = inject(UsersApi);
    private readonly route = inject(ActivatedRoute);
    private readonly auth = inject(Auth);
    private readonly destroyRef = inject(DestroyRef);

    protected readonly profile = signal<UserProfileResponse | null>(null);
    protected readonly loading = signal(false);
    protected readonly error = signal<string | null>(null);
    protected readonly friendBusy = signal(false);
    private loadSequence = 0;
    protected readonly breadcrumbs = computed<Breadcrumb[]>(() => [
        { label: 'Главная', link: '/' },
        { label: 'Пользователи', link: '/user/users' },
        { label: this.profile()?.username ?? 'Профиль' },
    ]);

    ngOnInit(): void {
        this.route.paramMap.pipe(takeUntilDestroyed(this.destroyRef)).subscribe((params) => {
            void this.load(params.get('username') ?? this.auth.user()?.username ?? '');
        });
    }

    protected sexLabel(sex: string | null | undefined): string {
        if ('m' === sex) {
            return 'Мужской';
        }

        if ('f' === sex) {
            return 'Женский';
        }

        return 'Не указан';
    }

    protected readonly flagUrl = countryFlagUrl;

    protected async toggleFriend(): Promise<void> {
        const profile = this.profile();

        if (null === profile || this.friendBusy()) {
            return;
        }

        this.friendBusy.set(true);
        this.error.set(null);
        const sequence = this.loadSequence;

        try {
            if (profile.isFriend) {
                await this.usersApi.removeFriend(profile.username);
            } else {
                await this.usersApi.addFriend(profile.username);
            }

            const updated = await this.usersApi.profile(profile.username);

            if (sequence === this.loadSequence) {
                this.profile.set(updated);
            }
        } catch (error) {
            if (sequence === this.loadSequence) {
                this.error.set(describeError(error));
            }
        } finally {
            this.friendBusy.set(false);
        }
    }

    private async load(username: string): Promise<void> {
        const sequence = ++this.loadSequence;

        this.profile.set(null);
        this.error.set(null);

        if ('' === username) {
            this.loading.set(false);
            this.error.set('Пользователь не найден.');

            return;
        }

        this.loading.set(true);

        try {
            const profile = await this.usersApi.profile(username);

            if (sequence !== this.loadSequence) {
                return;
            }

            this.profile.set(profile);
        } catch (error) {
            if (sequence !== this.loadSequence) {
                return;
            }

            this.error.set(describeError(error));
        } finally {
            if (sequence === this.loadSequence) {
                this.loading.set(false);
            }
        }
    }
}
