import { HttpErrorResponse } from '@angular/common/http';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import { TuiButton, TuiInput, TuiNotificationDirective } from '@taiga-ui/core';
import { TuiCardLarge } from '@taiga-ui/layout';

import { Auth } from '../../core/auth/auth';
import { describeError } from '../../core/api/problem-details';
import { Breadcrumb, Breadcrumbs } from '../../shared/breadcrumbs/breadcrumbs';
import { PasswordInput } from '../../shared/password-input/password-input';

@Component({
    imports: [Breadcrumbs, FormsModule, PasswordInput, TuiButton, TuiCardLarge, TuiInput, TuiNotificationDirective],
    selector: 'app-login',
    styleUrl: './login.css',
    templateUrl: './login.html',
})
export class Login implements OnInit {
    private readonly auth = inject(Auth);
    private readonly router = inject(Router);
    private readonly route = inject(ActivatedRoute);

    protected readonly breadcrumbs: Breadcrumb[] = [{ label: 'Главная', link: '/' }, { label: 'Вход' }];
    protected readonly loading = signal(false);
    protected readonly error = signal<string | null>(null);
    protected readonly registered = signal<string | null>(null);

    protected readonly username = signal('');
    protected readonly password = signal('');

    private returnUrl = '/';

    ngOnInit(): void {
        this.returnUrl = this.route.snapshot.queryParamMap.get('returnUrl') ?? '/';

        const registered = this.route.snapshot.queryParamMap.get('registered');

        if (registered) {
            this.username.set(registered);
            this.registered.set(registered);
        }

        if (this.auth.authenticated()) {
            void this.router.navigateByUrl(this.returnUrl);
        }
    }

    protected async submit(): Promise<void> {
        if ('' === this.username().trim() || '' === this.password()) {
            this.error.set('Введите логин и пароль.');

            return;
        }

        this.error.set(null);
        this.loading.set(true);

        try {
            await this.auth.login(this.username(), this.password());
            await this.router.navigateByUrl(this.returnUrl);
        } catch (error) {
            if (error instanceof HttpErrorResponse && (400 === error.status || 401 === error.status)) {
                this.error.set('Неверный логин или пароль.');
            } else {
                this.error.set(describeError(error));
            }
        } finally {
            this.loading.set(false);
        }
    }
}
