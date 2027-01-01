import { expect, test, type Page } from '@playwright/test';

const admin = { id: 1, username: 'admin', email: 'admin@example.com', roles: ['ROLE_ADMIN', 'ROLE_USER'] };

interface MockResponse {
    body: unknown;
    status?: number;
    contentType?: string;
}

const healthy: Record<string, MockResponse> = {
    '/api/admin/monitoring/system': {
        body: {
            general: {
                date: '2026-01-01T00:00:00Z',
                osName: 'Linux',
                kernel: '6.1',
                hostname: 'host',
                architecture: 'x86_64',
                uptime: 3600,
                virtualization: null,
                model: null,
                load: [0.1, 0.2, 0.3],
            },
            selinux: { enabled: true, mode: 'enforcing', policy: 'targeted' },
            apparmor: { enabled: false, profilesCount: 0, processesCount: 0 },
            cpu: { physical: 1, cores: 4, virtual: 8, hyperThreading: true, processors: [{ model: 'Example CPU', speed: 2400 }] },
            memory: {
                total: 1024,
                used: 512,
                free: 256,
                available: 512,
                shared: 0,
                buffers: 64,
                cached: 128,
                swapTotal: 512,
                swapUsed: 0,
                swapFree: 512,
            },
            network: [
                {
                    name: 'eth0',
                    state: 'up',
                    statsSent: { bytes: 1024, errors: 0, packets: 1 },
                    statsReceived: { bytes: 2048, errors: 0, packets: 2 },
                },
            ],
            disk: {
                drives: [{ name: 'sda', device: '/dev/sda', size: 1024 }],
                mounts: [{ mount: '/', type: 'ext4', size: 1024, used: 512, free: 512, usedPercent: 50, freePercent: 50 }],
            },
        },
    },
    '/api/admin/monitoring/php': {
        body: {
            version: '8.6.1',
            memoryLimit: 134217728,
            realpathCacheSizeUsed: 1024,
            realpathCacheSizeAllowed: 4096,
            extensions: ['Core', 'json'],
            opcache: { enabled: true, cachedScripts: 10, usedMemory: 1024, freeMemory: 2048, hits: 100, misses: 2, cachedInternedStrings: 5 },
            apcu: { enabled: true, cachedVariables: 20, usedMemory: 512, freeMemory: 1024, hits: 50, misses: 1 },
        },
    },
    '/api/admin/monitoring/frankenphp': {
        body: {
            version: '1.0',
            listModules: ['core'],
            reservedThreadCount: 1,
            processes: [{ pid: 1, master: true, uptime: 3600, vmPeak: 1024, vmSize: 512 }],
            threads: [{ index: 0, state: 'active', busy: true, requestCount: 10, memoryUsage: 1024, currentMethod: 'GET', currentUri: '/admin' }],
        },
    },
    '/api/admin/monitoring/mysql': {
        body: {
            version: '9.7.4',
            sqlMode: 'STRICT',
            maxConnections: 151,
            maxUsedConnections: 3,
            uptime: 3600,
            innodbBufferPoolSize: 134217728,
            dataLength: 1024,
            indexLength: 512,
        },
    },
    '/api/admin/monitoring/manticore': { body: { version: '6.0', uptime: 3600, commandSearch: 7 } },
    '/api/admin/monitoring/messenger': { body: { async: 1, failed: 0 } },
    '/api/admin/monitoring/messenger/failed': { body: { items: [] } },
    '/api/admin/monitoring/messenger/failed/retry': { body: { retried: 2, failed: 0 } },
    '/api/admin/monitoring/mailer': {
        body: {
            scheme: 'smtp',
            host: 'localhost',
            port: 25,
            checked: true,
            available: true,
            error: null,
            time: 1.5,
            tls: false,
            banner: 'localhost',
            capabilities: ['SIZE'],
            authenticated: null,
        },
    },
    '/api/admin/monitoring/services': {
        body: {
            services: [
                { name: 'frankenphp.service', found: true, state: 'active', started: true },
                { name: 'mysql.service', found: true, state: 'active', started: true },
            ],
        },
    },
};

async function openMonitoring(page: Page, overrides: Record<string, MockResponse> = {}): Promise<void> {
    const responses = { ...healthy, ...overrides };

    await page.addInitScript(() => localStorage.setItem('wapinet.api.token', 'e2e-token'));
    await page.route('**/api/me', (route) => route.fulfill({ json: admin }));
    await page.route('**/api/online/count', (route) => route.fulfill({ json: { count: 1 } }));
    await page.route('**/api/admin/monitoring/**', async (route) => {
        const path = new URL(route.request().url()).pathname;
        const response = responses[path];

        if (!response) {
            await route.fulfill({ status: 404, json: { detail: 'Not found' } });

            return;
        }

        await route.fulfill({
            status: response.status ?? 200,
            contentType: response.contentType ?? 'application/json',
            body: JSON.stringify(response.body),
        });
    });

    await page.goto('/admin/monitoring');
}

test('monitoring groups cards, shows healthy status and keeps secondary details collapsed', async ({ page }) => {
    await openMonitoring(page);

    await expect(page).toHaveTitle(/Мониторинг/);
    await expect(page.getByRole('heading', { name: 'Мониторинг' })).toBeVisible();
    await expect(page.locator('.app-section-head [tuiBadge]')).toHaveText('Всё в порядке');
    await expect(page.locator('.admin-card')).toHaveCount(8);

    const titles = await page.locator('.admin-card__title').allTextContents();

    expect(titles.map((title) => title.trim())).toEqual(['Сервисы', 'Очередь Messenger', 'Почта', 'PHP', 'MySQL', 'Manticore', 'FrankenPHP', 'Система']);
    await expect(page.locator('.admin-card__head [tuiBadge]', { hasText: 'OK' })).toHaveCount(8);

    const system = page.locator('.admin-card[aria-labelledby="monitoring-system"]');

    await expect(system.getByText('eth0 (up)')).toBeHidden();
    await system.locator('summary', { hasText: 'Сеть и накопители' }).click();
    await expect(system.getByText('eth0 (up)')).toBeVisible();
    await expect(system.locator('dt', { hasText: /^sda$/ })).toBeVisible();

    const frankenphp = page.locator('.admin-card[aria-labelledby="monitoring-frankenphp"]');

    await frankenphp.locator('summary', { hasText: 'Потоки (1)' }).click();
    await expect(frankenphp.getByText('GET /admin')).toBeVisible();
});

test('monitoring surfaces problems and lets the administrator retry failed messages', async ({ page }) => {
    await openMonitoring(page, {
        '/api/admin/monitoring/frankenphp': {
            status: 503,
            contentType: 'application/problem+json',
            body: { detail: 'FrankenPHP недоступен.' },
        },
        '/api/admin/monitoring/messenger': { body: { async: 0, failed: 2 } },
        '/api/admin/monitoring/messenger/failed': {
            body: { items: [{ id: '1', class: 'App\\Message\\FriendAddMessage', failedAt: '2026-01-01T00:00:00Z', error: 'SMTP timeout' }] },
        },
        '/api/admin/monitoring/mailer': {
            body: { ...(healthy['/api/admin/monitoring/mailer'].body as object), available: false, error: 'SMTP timeout' },
        },
    });

    await expect(page.locator('.app-section-head [tuiBadge]')).toHaveText('Проблем: 3');
    await expect(page.locator('[tuiNotification]', { hasText: 'Проблемы:' })).toContainText('FrankenPHP недоступен.');
    await expect(page.locator('[tuiNotification]', { hasText: 'Проблемы:' })).toContainText('SMTP timeout');

    await page.getByRole('button', { name: 'Показать ошибки' }).click();
    await expect(page.locator('.admin-monitoring__failed')).toContainText('App\\Message\\FriendAddMessage');
    await expect(page.locator('.admin-monitoring__failed')).toContainText('SMTP timeout');

    await page.getByRole('button', { name: 'Повторить', exact: true }).click();
    await page.locator('tui-dialog').getByRole('button', { name: 'Повторить', exact: true }).click();

    await expect(page.getByText('Повторно отправлено: 2.')).toBeVisible();
});

test('monitoring sends a test email to the entered recipient', async ({ page }) => {
    let requestBody: unknown = null;

    await page.addInitScript(() => localStorage.setItem('wapinet.api.token', 'e2e-token'));
    await page.route('**/api/me', (route) => route.fulfill({ json: admin }));
    await page.route('**/api/online/count', (route) => route.fulfill({ json: { count: 1 } }));
    await page.route('**/api/admin/monitoring/**', async (route) => {
        const path = new URL(route.request().url()).pathname;

        if ('/api/admin/monitoring/mailer/test' === path) {
            requestBody = route.request().postDataJSON();
            const email = (requestBody as { email: string }).email;

            await route.fulfill({ json: { email } });

            return;
        }

        const response = healthy[path] ?? { body: {} };

        await route.fulfill({
            status: response.status ?? 200,
            contentType: response.contentType ?? 'application/json',
            body: JSON.stringify(response.body),
        });
    });
    await page.goto('/admin/monitoring');

    const mailer = page.locator('.admin-card[aria-labelledby="monitoring-mailer"]');
    const dialog = page.locator('tui-dialog');

    await mailer.getByRole('button', { name: 'Проверить отправку' }).click();
    await dialog.locator('input[name="testMailRecipient"]').fill('not-an-email');
    await dialog.getByRole('button', { name: 'Отправить', exact: true }).click();
    await expect(dialog.locator('[tuiNotification]')).toContainText('Укажите корректный email получателя.');

    await dialog.locator('input[name="testMailRecipient"]').fill('recipient@example.com');
    await dialog.getByRole('button', { name: 'Отправить', exact: true }).click();

    await expect(dialog).toBeHidden();
    await expect(page.getByText('Письмо отправлено на recipient@example.com.')).toBeVisible();
    expect(requestBody).toEqual({ email: 'recipient@example.com' });
});
