import { Injectable, inject } from '@angular/core';

import { Api } from '../../api/generated/api';
import {
    getApiAdminMonitoringFrankenphp,
    getApiAdminMonitoringMailer,
    getApiAdminMonitoringManticore,
    getApiAdminMonitoringMessenger,
    getApiAdminMonitoringMessengerFailed,
    getApiAdminMonitoringMysql,
    getApiAdminMonitoringPhp,
    getApiAdminMonitoringServices,
    getApiAdminMonitoringSystem,
    postApiAdminMonitoringMailerTest,
    postApiAdminMonitoringMessengerFailedRetry,
} from '../../api/generated/functions';
import {
    MonitoringFailedMessagesResponse,
    MonitoringFrankenphpResponse,
    MonitoringMailerResponse,
    MonitoringManticoreResponse,
    MonitoringMessengerResponse,
    MonitoringMysqlResponse,
    MonitoringPhpResponse,
    MonitoringRetryResponse,
    MonitoringServicesResponse,
    MonitoringSystemResponse,
    MonitoringTestMailResponse,
} from '../../api/generated/models';

@Injectable({ providedIn: 'root' })
export class MonitoringApi {
    private readonly api = inject(Api);

    system(): Promise<MonitoringSystemResponse> {
        return this.api.invoke(getApiAdminMonitoringSystem, {});
    }

    php(): Promise<MonitoringPhpResponse> {
        return this.api.invoke(getApiAdminMonitoringPhp, {});
    }

    frankenphp(): Promise<MonitoringFrankenphpResponse> {
        return this.api.invoke(getApiAdminMonitoringFrankenphp, {});
    }

    mysql(): Promise<MonitoringMysqlResponse> {
        return this.api.invoke(getApiAdminMonitoringMysql, {});
    }

    manticore(): Promise<MonitoringManticoreResponse> {
        return this.api.invoke(getApiAdminMonitoringManticore, {});
    }

    messenger(): Promise<MonitoringMessengerResponse> {
        return this.api.invoke(getApiAdminMonitoringMessenger, {});
    }

    mailer(): Promise<MonitoringMailerResponse> {
        return this.api.invoke(getApiAdminMonitoringMailer, {});
    }

    services(): Promise<MonitoringServicesResponse> {
        return this.api.invoke(getApiAdminMonitoringServices, {});
    }

    failedMessages(): Promise<MonitoringFailedMessagesResponse> {
        return this.api.invoke(getApiAdminMonitoringMessengerFailed, {});
    }

    retryFailedMessages(): Promise<MonitoringRetryResponse> {
        return this.api.invoke(postApiAdminMonitoringMessengerFailedRetry, {});
    }

    sendTestMail(email: string): Promise<MonitoringTestMailResponse> {
        return this.api.invoke(postApiAdminMonitoringMailerTest, { body: { email } });
    }
}
