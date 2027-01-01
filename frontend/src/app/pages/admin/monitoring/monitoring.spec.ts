import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';

import { MonitoringApi } from '../../../core/api/monitoring-api';
import { AdminMonitoring } from './monitoring';

describe('AdminMonitoring', () => {
    const api = {
        system: vi.fn(),
        php: vi.fn(),
        frankenphp: vi.fn(),
        mysql: vi.fn(),
        manticore: vi.fn(),
        messenger: vi.fn(),
        mailer: vi.fn(),
        services: vi.fn(),
        failedMessages: vi.fn(),
        retryFailedMessages: vi.fn(),
        sendTestMail: vi.fn(),
    };

    beforeEach(async () => {
        vi.resetAllMocks();
        api.system.mockResolvedValue({
            general: {
                date: '2026-01-01T00:00:00Z',
                osName: 'Linux',
                kernel: '6.1',
                hostname: 'host',
                architecture: 'x86_64',
                uptime: 3600,
                virtualization: null,
                model: null,
                load: [0.1],
            },
            selinux: null,
            apparmor: null,
            cpu: null,
            memory: null,
            network: [],
            disk: { drives: [], mounts: [] },
        });
        api.php.mockResolvedValue({
            version: '8.6.1',
            memoryLimit: 134217728,
            realpathCacheSizeUsed: 1024,
            realpathCacheSizeAllowed: 4096,
            extensions: ['Core', 'json'],
            opcache: { enabled: false },
            apcu: { enabled: false },
        });
        api.frankenphp.mockRejectedValue(new Error('unavailable'));
        api.mysql.mockResolvedValue({
            version: '9.7.4',
            sqlMode: 'STRICT',
            maxConnections: 151,
            maxUsedConnections: 3,
            uptime: 100,
            innodbBufferPoolSize: 134217728,
            dataLength: 1024,
            indexLength: 512,
        });
        api.manticore.mockResolvedValue({ version: '6.0', uptime: 50, commandSearch: 7 });
        api.messenger.mockResolvedValue({ async: 1, failed: 0 });
        api.mailer.mockResolvedValue({
            scheme: 'smtp',
            host: 'localhost',
            port: 25,
            checked: true,
            available: true,
            error: null,
            time: 1.5,
            tls: false,
            banner: 'banner',
            capabilities: ['SIZE'],
            authenticated: null,
        });
        api.services.mockResolvedValue({
            services: [{ name: 'mysql.service', found: true, state: 'active', started: true }],
        });
        api.failedMessages.mockResolvedValue({ items: [] });
        api.retryFailedMessages.mockResolvedValue({ retried: 0, failed: 0 });
        api.sendTestMail.mockResolvedValue({ email: 'recipient@example.com' });

        await TestBed.configureTestingModule({
            imports: [AdminMonitoring],
            providers: [{ provide: MonitoringApi, useValue: api }, provideRouter([]), provideTaiga()],
        }).compileComponents();
    });

    async function render(): Promise<HTMLElement> {
        const fixture = TestBed.createComponent(AdminMonitoring);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        return fixture.nativeElement as HTMLElement;
    }

    it('loads every monitoring subsystem in parallel and isolates failures', async () => {
        const element = await render();

        expect(api.system).toHaveBeenCalledTimes(1);
        expect(api.php).toHaveBeenCalledTimes(1);
        expect(api.frankenphp).toHaveBeenCalledTimes(1);
        expect(api.mysql).toHaveBeenCalledTimes(1);
        expect(api.manticore).toHaveBeenCalledTimes(1);
        expect(api.messenger).toHaveBeenCalledTimes(1);
        expect(api.mailer).toHaveBeenCalledTimes(1);
        expect(api.services).toHaveBeenCalledTimes(1);

        const cards = Array.from(element.querySelectorAll('.admin-card'));

        expect(cards).toHaveLength(8);
        expect(cards[0].textContent).toContain('MySQL');
        expect(cards[1].textContent).toContain('Очередь Messenger');
        expect(cards[2].textContent).toContain('Доступен');
        expect(cards[3].textContent).toContain('8.6.1');
        expect(cards[4].textContent).toContain('9.7.4');
        expect(cards[5].textContent).toContain('6.0');
        expect(cards[6].textContent).toContain('unavailable');
        expect(cards[7].textContent).toContain('Linux x86_64');
        expect(element.textContent).toContain('Проблем: 1');
        expect(element.textContent).toContain('Проблемы:');
        expect(element.textContent).toContain('FrankenPHP: unavailable');
        expect(cards[6].querySelector('.admin-card__head')?.textContent).toContain('Ошибка');
        expect(cards[7].querySelector('.admin-card__head')?.textContent).toContain('OK');
        expect(cards[7].querySelector('details')?.hasAttribute('open')).toBe(false);
    });

    it('shows a healthy status and keeps secondary system details collapsed', async () => {
        api.frankenphp.mockResolvedValueOnce({
            version: '1.0',
            listModules: ['core'],
            processes: [],
            threads: [],
            reservedThreadCount: 0,
        });

        const element = await render();

        expect(element.textContent).toContain('Всё в порядке');
        expect(element.textContent).not.toContain('Проблемы:');

        const system = element.querySelector('.admin-card[aria-labelledby="monitoring-system"]') as HTMLElement;
        const details = system.querySelector('details') as HTMLDetailsElement;

        expect(details.querySelector('summary')?.textContent).toContain('Сеть и накопители');
        expect(details.open).toBe(false);
    });

    it('reports failed messenger, services and mailer states', async () => {
        api.messenger.mockResolvedValueOnce({ async: 0, failed: 3 });
        api.mailer.mockResolvedValueOnce({
            scheme: 'smtp',
            host: 'localhost',
            port: 25,
            checked: true,
            available: false,
            error: 'Connection refused',
            time: null,
            tls: false,
            banner: null,
            capabilities: [],
            authenticated: null,
        });
        api.services.mockResolvedValueOnce({
            services: [
                { name: 'mysql.service', found: true, state: 'active', started: true },
                { name: 'scheduler.service', found: true, state: 'failed', started: false },
                { name: 'manticore.service', found: false, state: null, started: false },
            ],
        });

        const element = await render();

        expect(element.querySelector('.admin-card[aria-labelledby="monitoring-messenger"] .admin-card__head')?.textContent).toContain('Ошибок: 3');
        expect(element.querySelector('.admin-card[aria-labelledby="monitoring-mailer"] .admin-card__head')?.textContent).toContain('Недоступен');
        expect(element.querySelector('.admin-card[aria-labelledby="monitoring-services"] .admin-card__head')?.textContent).toContain('Проблем: 2');
        expect(element.textContent).toContain('Сервис Manticore: не найден');
    });

    it('runs monitoring actions through the API', async () => {
        const fixture = TestBed.createComponent(AdminMonitoring);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));

        const component = fixture.componentInstance as unknown as {
            runAction(action: 'retry-failed'): Promise<void>;
            sendTestMail(): Promise<void>;
            testMailRecipient: { set(value: string): void };
            testMailError: { (): string | null };
        };

        component.testMailRecipient.set('recipient@example.com');
        await component.sendTestMail();

        expect(api.sendTestMail).toHaveBeenCalledWith('recipient@example.com');

        component.testMailRecipient.set('');
        await component.sendTestMail();

        expect(component.testMailError()).toBe('Укажите email получателя.');
        expect(api.sendTestMail).toHaveBeenCalledTimes(1);

        component.testMailRecipient.set('not-an-email');
        await component.sendTestMail();

        expect(component.testMailError()).toBe('Укажите корректный email получателя.');
        expect(api.sendTestMail).toHaveBeenCalledTimes(1);

        api.retryFailedMessages.mockResolvedValueOnce({ retried: 2, failed: 0 });
        await component.runAction('retry-failed');

        expect(api.retryFailedMessages).toHaveBeenCalledTimes(1);
    });
});
