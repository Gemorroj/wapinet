import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { TuiBadge } from '@taiga-ui/kit/components/badge';
import { TuiButton, TuiLoader, TuiNotificationDirective, TuiTitle } from '@taiga-ui/core';

import {
    MonitoringFailedMessage,
    MonitoringFrankenphpResponse,
    MonitoringMailerResponse,
    MonitoringManticoreResponse,
    MonitoringMessengerResponse,
    MonitoringMysqlResponse,
    MonitoringPhpResponse,
    MonitoringServicesResponse,
    MonitoringSystemResponse,
} from '../../../api/generated/models';
import { MonitoringApi } from '../../../core/api/monitoring-api';
import { describeError } from '../../../core/api/problem-details';
import { formatBytes } from '../../../core/format/format-bytes';
import { formatDuration } from '../../../core/format/format-duration';
import { Breadcrumb, Breadcrumbs } from '../../../shared/breadcrumbs/breadcrumbs';

interface Loadable<T> {
    readonly loading: boolean;
    readonly data: T | null;
    readonly error: string | null;
}

interface BadgeStatus {
    readonly appearance: 'positive' | 'warning' | 'negative';
    readonly label: string;
}

interface MonitoringState {
    readonly system: Loadable<MonitoringSystemResponse>;
    readonly php: Loadable<MonitoringPhpResponse>;
    readonly frankenphp: Loadable<MonitoringFrankenphpResponse>;
    readonly mysql: Loadable<MonitoringMysqlResponse>;
    readonly manticore: Loadable<MonitoringManticoreResponse>;
    readonly messenger: Loadable<MonitoringMessengerResponse>;
    readonly mailer: Loadable<MonitoringMailerResponse>;
    readonly services: Loadable<MonitoringServicesResponse>;
}

type ActionKey = 'retry-failed' | 'test-mail';

const pending = <T>(): Loadable<T> => ({ loading: true, data: null, error: null });

function initialState(): MonitoringState {
    return {
        system: pending(),
        php: pending(),
        frankenphp: pending(),
        mysql: pending(),
        manticore: pending(),
        messenger: pending(),
        mailer: pending(),
        services: pending(),
    };
}

function toLoadable<T>(result: PromiseSettledResult<T>): Loadable<T> {
    return 'fulfilled' === result.status
        ? { loading: false, data: result.value, error: null }
        : { loading: false, data: null, error: describeError(result.reason) };
}

@Component({
    imports: [Breadcrumbs, TuiBadge, TuiButton, TuiLoader, TuiNotificationDirective, TuiTitle],
    selector: 'app-admin-monitoring',
    styleUrl: './monitoring.css',
    templateUrl: './monitoring.html',
})
export class AdminMonitoring implements OnInit {
    private readonly monitoringApi = inject(MonitoringApi);

    protected readonly breadcrumbs: Breadcrumb[] = [{ label: 'Главная', link: '/' }, { label: 'Админка', link: '/admin' }, { label: 'Мониторинг' }];
    protected readonly state = signal<MonitoringState>(initialState());
    protected readonly updatedAt = signal<Date | null>(null);
    protected readonly refreshing = signal(false);
    protected readonly pendingAction = signal<ActionKey | null>(null);
    protected readonly runningAction = signal<ActionKey | null>(null);
    protected readonly actionNotice = signal<string | null>(null);
    protected readonly actionError = signal<string | null>(null);
    protected readonly failedMessages = signal<MonitoringFailedMessage[] | null>(null);
    protected readonly failedLoading = signal(false);
    protected readonly serviceLabels: Record<string, string> = {
        'frankenphp.service': 'FrankenPHP',
        'mysql.service': 'MySQL',
        'messenger.service': 'Messenger',
        'scheduler.service': 'Scheduler',
        'multi-user.target': 'Systemd',
        'manticore.service': 'Manticore',
        'ssh.service': 'OpenSSH',
    };

    protected readonly problems = computed(() => {
        const state = this.state();
        const problems: string[] = [];

        if (state.system.error) {
            problems.push(`Система: ${state.system.error}`);
        }
        if (state.php.error) {
            problems.push(`PHP: ${state.php.error}`);
        }
        if (state.frankenphp.error) {
            problems.push(`FrankenPHP: ${state.frankenphp.error}`);
        }
        if (state.mysql.error) {
            problems.push(`MySQL: ${state.mysql.error}`);
        }
        if (state.manticore.error) {
            problems.push(`Manticore: ${state.manticore.error}`);
        }
        if (state.messenger.error) {
            problems.push(`Messenger: ${state.messenger.error}`);
        }
        if (state.mailer.error) {
            problems.push(`Почта: ${state.mailer.error}`);
        }
        if (state.services.error) {
            problems.push(`Сервисы: ${state.services.error}`);
        }

        const failed = state.messenger.data?.failed ?? null;

        if (null !== failed && failed > 0) {
            problems.push(`Messenger: ошибок — ${failed}.`);
        }

        const mailer = state.mailer.data;

        if (null !== mailer && mailer.checked && !mailer.available) {
            problems.push(`Почта: ${mailer.error ?? 'SMTP недоступен.'}`);
        }

        for (const service of state.services.data?.services ?? []) {
            if (service.found && !service.started) {
                problems.push(`Сервис ${this.serviceLabel(service.name)}: ${service.state ?? 'не запущен'}.`);
            }
        }

        return problems;
    });

    async ngOnInit(): Promise<void> {
        await this.load();
    }

    protected async load(): Promise<void> {
        this.refreshing.set(true);
        this.state.set(initialState());

        const [system, php, frankenphp, mysql, manticore, messenger, mailer, services] = await Promise.allSettled([
            this.monitoringApi.system(),
            this.monitoringApi.php(),
            this.monitoringApi.frankenphp(),
            this.monitoringApi.mysql(),
            this.monitoringApi.manticore(),
            this.monitoringApi.messenger(),
            this.monitoringApi.mailer(),
            this.monitoringApi.services(),
        ]);

        this.state.set({
            system: toLoadable(system),
            php: toLoadable(php),
            frankenphp: toLoadable(frankenphp),
            mysql: toLoadable(mysql),
            manticore: toLoadable(manticore),
            messenger: toLoadable(messenger),
            mailer: toLoadable(mailer),
            services: toLoadable(services),
        });
        this.updatedAt.set(new Date());
        this.refreshing.set(false);
    }

    protected bytes(value: number | null | undefined): string {
        return null === value || undefined === value ? '—' : formatBytes(value);
    }

    protected duration(value: number | null | undefined): string {
        return null === value || undefined === value ? '—' : formatDuration(value);
    }

    protected time(value: string | Date | null | undefined): string {
        return null === value || undefined === value ? '—' : new Date(value).toLocaleTimeString('ru-RU');
    }

    protected dateTime(value: string | null | undefined): string {
        return null === value || undefined === value ? '—' : new Date(value).toLocaleString('ru-RU');
    }

    protected serviceLabel(name: string): string {
        return this.serviceLabels[name] ?? name;
    }

    protected cardStatus(loadable: Loadable<unknown>): BadgeStatus | null {
        if (loadable.loading) {
            return null;
        }

        return loadable.error ? { appearance: 'negative', label: 'Ошибка' } : { appearance: 'positive', label: 'OK' };
    }

    protected servicesStatus(loadable: Loadable<MonitoringServicesResponse>): BadgeStatus | null {
        const status = this.cardStatus(loadable);

        if (null !== status || loadable.loading) {
            return status;
        }

        const failed = (loadable.data?.services ?? []).filter((service) => !service.found || !service.started).length;

        return failed > 0 ? { appearance: 'warning', label: `Проблем: ${failed}` } : { appearance: 'positive', label: 'OK' };
    }

    protected messengerStatus(loadable: Loadable<MonitoringMessengerResponse>): BadgeStatus | null {
        const status = this.cardStatus(loadable);

        if (null !== status || loadable.loading) {
            return status;
        }

        const failed = loadable.data?.failed ?? null;

        if (null === failed) {
            return { appearance: 'warning', label: 'Неизвестно' };
        }

        return failed > 0 ? { appearance: 'negative', label: `Ошибок: ${failed}` } : { appearance: 'positive', label: 'OK' };
    }

    protected mailerStatus(loadable: Loadable<MonitoringMailerResponse>): BadgeStatus | null {
        const status = this.cardStatus(loadable);

        if (null !== status || loadable.loading) {
            return status;
        }

        const data = loadable.data;

        if (null === data || !data.checked) {
            return { appearance: 'warning', label: 'Не проверяется' };
        }

        return data.available ? { appearance: 'positive', label: 'OK' } : { appearance: 'negative', label: 'Недоступен' };
    }

    protected async showFailedMessages(): Promise<void> {
        if (null !== this.failedMessages()) {
            this.failedMessages.set(null);
            return;
        }

        this.failedLoading.set(true);
        this.actionError.set(null);

        try {
            const response = await this.monitoringApi.failedMessages();
            this.failedMessages.set(response.items);
        } catch (error) {
            this.actionError.set(describeError(error));
        } finally {
            this.failedLoading.set(false);
        }
    }

    protected confirmAction(action: ActionKey): void {
        this.pendingAction.set(action);
    }

    protected async runAction(action: ActionKey): Promise<void> {
        this.pendingAction.set(null);
        this.runningAction.set(action);
        this.actionError.set(null);
        this.actionNotice.set(null);

        try {
            if ('retry-failed' === action) {
                const result = await this.monitoringApi.retryFailedMessages();
                const failed = result.failed > 0 ? `, ошибок: ${result.failed}` : '';
                this.actionNotice.set(`Повторно отправлено: ${result.retried}${failed}.`);
                this.failedMessages.set(null);
                await this.load();
            } else {
                const result = await this.monitoringApi.sendTestMail();
                this.actionNotice.set(`Письмо отправлено на ${result.email}.`);
            }
        } catch (error) {
            this.actionError.set(describeError(error));
        } finally {
            this.runningAction.set(null);
        }
    }
}
