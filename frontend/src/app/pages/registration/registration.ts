import { Component, OnInit, ViewChild, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { TuiButton, TuiInput, TuiNotificationDirective } from '@taiga-ui/core';
import { TuiCardLarge } from '@taiga-ui/layout';

import { AppConfigService } from '../../core/app-config';
import { describeError } from '../../core/api/problem-details';
import { UsersApi } from '../../core/api/users-api';
import { Breadcrumb, Breadcrumbs } from '../../shared/breadcrumbs/breadcrumbs';
import { Captcha } from '../../shared/captcha/captcha';
import { PasswordInput } from '../../shared/password-input/password-input';

@Component({
    imports: [Breadcrumbs, Captcha, FormsModule, PasswordInput, RouterLink, TuiButton, TuiCardLarge, TuiInput, TuiNotificationDirective],
    selector: 'app-registration',
    styleUrl: './registration.css',
    templateUrl: './registration.html',
})
export class Registration implements OnInit {
    private readonly usersApi = inject(UsersApi);
    protected readonly appConfig = inject(AppConfigService);
    private readonly router = inject(Router);

    @ViewChild(Captcha) private captcha?: Captcha;

    protected readonly breadcrumbs: Breadcrumb[] = [{ label: 'Главная', link: '/' }, { label: 'Регистрация' }];
    protected readonly loading = signal(false);
    protected readonly error = signal<string | null>(null);
    protected readonly captchaActive = signal(false);
    protected readonly captchaToken = signal<string | null>(null);
    protected readonly username = signal('');
    protected readonly email = signal('');
    protected readonly password = signal('');
    protected readonly passwordRepeat = signal('');

    async ngOnInit(): Promise<void> {
        try {
            await this.appConfig.load();
        } catch {
            // The captcha is optional; registration still works without the config.
        }
    }

    protected async submit(): Promise<void> {
        this.error.set(null);
        const username = this.username().trim();
        const email = this.email().trim();
        const password = this.password();

        if (username.length < 3) {
            this.error.set('Логин должен быть не короче 3 символов.');

            return;
        }

        if (!/^[\p{L}\p{N}][\p{L}\p{N}_.-]*$/u.test(username)) {
            this.error.set('Логин может содержать буквы, цифры, точку, дефис и подчёркивание.');

            return;
        }

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            this.error.set('Укажите корректный e-mail.');

            return;
        }

        if (password.length < 6) {
            this.error.set('Пароль должен быть не короче 6 символов.');

            return;
        }

        if (password !== this.passwordRepeat()) {
            this.error.set('Пароли не совпадают.');

            return;
        }

        if (this.appConfig.config()?.captcha?.enabled) {
            if (!this.captchaActive()) {
                this.captchaActive.set(true);
                this.error.set('Подтвердите, что вы не робот.');

                return;
            }

            if (!this.captchaToken()) {
                this.error.set('Подтвердите, что вы не робот.');

                return;
            }
        }

        this.loading.set(true);

        try {
            await this.usersApi.register({
                username,
                email,
                password,
                captchaToken: this.captchaToken(),
            });

            await this.router.navigate(['/login'], { queryParams: { registered: username } });
        } catch (error) {
            if (this.appConfig.config()?.captcha?.enabled) {
                this.captchaToken.set(null);
                this.captcha?.reset();
            }

            this.error.set(describeError(error));
        } finally {
            this.loading.set(false);
        }
    }

    protected onCaptchaFailed(): void {
        this.error.set('Не удалось загрузить капчу. Обновите страницу.');
    }
}
