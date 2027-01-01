import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { ActivatedRoute, convertToParamMap, provideRouter } from '@angular/router';
import { TuiRoot, provideTaiga, tuiHintOptionsProvider } from '@taiga-ui/core';
import { BehaviorSubject } from 'rxjs';

import { AppConfigService } from '../../core/app-config';
import { Auth } from '../../core/auth/auth';
import { GuestbookApi } from '../../core/api/guestbook-api';
import { YandexCaptcha } from '../../core/auth/yandex-captcha';
import { Guestbook } from './guestbook';

@Component({
    imports: [Guestbook, TuiRoot],
    template: `<tui-root><app-guestbook /></tui-root>`,
})
class TestHost {}

describe('Guestbook', () => {
    const list = vi.fn().mockResolvedValue({
        items: [
            {
                id: 1,
                message: 'Привет',
                messageHtml: 'Привет',
                createdAt: '2026-01-01T12:00:00+00:00',
                user: { id: 1, username: 'alice' },
                avatarUrl: 'https://gravatar.com/avatar/1',
                isOnline: true,
                ip: null,
                browser: null,
            },
            {
                id: 2,
                message: 'Аноним',
                messageHtml: 'Аноним',
                createdAt: '2026-01-01T12:00:00+00:00',
                user: null,
                avatarUrl: 'https://gravatar.com/avatar/0',
                isOnline: false,
                ip: '1.2.3.4',
                browser: 'Firefox',
                countryCode: 'BY',
                countryName: 'Беларусь',
            },
        ],
        total: 1,
        page: 1,
        perPage: 10,
    });
    const create = vi.fn().mockResolvedValue({});
    const update = vi.fn().mockResolvedValue({});
    const remove = vi.fn().mockResolvedValue(undefined);
    const insight = vi.fn().mockResolvedValue({
        ip: '1.2.3.4',
        kind: 'hosting',
        organization: 'Example Hosting',
        asn: 64500,
        ptr: 'host.example',
        reputation: { appears: false, torExit: true },
        geo: { country: 'Беларусь', countryCode: 'BY' },
    });
    let admin = false;
    let configValue: { captcha: { enabled: boolean; siteKey: string } } | null = null;
    const config = { config: () => configValue, load: vi.fn().mockResolvedValue(undefined) };
    const auth = { authenticated: () => false, user: () => null, isAdmin: () => admin };
    const captcha = { render: vi.fn().mockResolvedValue(1), reset: vi.fn(), destroy: vi.fn() };
    const queryParams = new BehaviorSubject(convertToParamMap({}));
    const route = { queryParamMap: queryParams.asObservable() };

    beforeEach(async () => {
        list.mockClear();
        create.mockClear();
        update.mockClear();
        remove.mockClear();
        insight.mockClear();
        admin = false;
        captcha.render.mockClear();
        captcha.reset.mockClear();
        captcha.destroy.mockClear();
        configValue = null;
        queryParams.next(convertToParamMap({}));

        await TestBed.configureTestingModule({
            imports: [Guestbook],
            providers: [
                { provide: GuestbookApi, useValue: { list, create, insight, update, delete: remove } },
                { provide: AppConfigService, useValue: config },
                { provide: Auth, useValue: auth },
                { provide: YandexCaptcha, useValue: captcha },
                provideRouter([]),
                { provide: ActivatedRoute, useValue: route },
                provideTaiga(),
                tuiHintOptionsProvider({ showDelay: 0, hideDelay: 0 }),
            ],
        }).compileComponents();
    });

    it('renders messages', async () => {
        const fixture = TestBed.createComponent(Guestbook);

        await fixture.whenStable();
        fixture.detectChanges();

        expect(list).toHaveBeenCalledWith(1);
        expect(fixture.nativeElement.textContent).toContain('alice');
        expect(fixture.nativeElement.textContent).toContain('Привет');
        expect(fixture.nativeElement.querySelector('a[href="/user/profile/alice"]')).not.toBeNull();

        fixture.destroy();
    });

    it('links to individual messages by date and resolves a message permalink', async () => {
        queryParams.next(convertToParamMap({ post: '2' }));

        const fixture = TestBed.createComponent(Guestbook);

        await fixture.whenStable();
        await fixture.detectChanges();

        expect(list).toHaveBeenCalledWith(1, 2);
        const element = fixture.nativeElement as HTMLElement;

        expect(element.querySelector('a.guestbook__permalink')?.getAttribute('href')).toBe('/guestbook?post=1');
        expect(element.querySelector('#guestbook-message-2')?.classList.contains('guestbook__message_target')).toBe(true);

        fixture.destroy();
    });

    it('renders compact comment avatars', async () => {
        const fixture = TestBed.createComponent(Guestbook);

        await fixture.whenStable();
        fixture.detectChanges();

        expect(fixture.nativeElement.querySelectorAll('.app-comment')).toHaveLength(2);
        expect(fixture.nativeElement.querySelector('[tuiAvatar]').getAttribute('data-size')).toBe('xs');

        fixture.destroy();
    });

    it('sends a message', async () => {
        const fixture = TestBed.createComponent(Guestbook);

        await fixture.whenStable();
        fixture.detectChanges();

        const textarea = fixture.nativeElement.querySelector('textarea[name="message"]') as HTMLTextAreaElement;

        textarea.value = 'Новое сообщение';
        textarea.dispatchEvent(new Event('input'));
        await fixture.whenStable();

        const form = fixture.nativeElement.querySelector('form') as HTMLFormElement;

        form.dispatchEvent(new Event('submit'));
        await fixture.whenStable();

        expect(create).toHaveBeenCalledWith({
            message: 'Новое сообщение',
            captchaToken: null,
            bCheck: null,
        });

        fixture.destroy();
    });

    it('shows anonymous details in a hint on demand', async () => {
        const fixture = TestBed.createComponent(TestHost);

        await fixture.whenStable();
        fixture.detectChanges();

        expect(document.querySelector('tui-hint')).toBeNull();
        expect(insight).not.toHaveBeenCalled();

        const flag = fixture.nativeElement.querySelector('.guestbook__flag') as HTMLImageElement;

        expect(flag.src).toContain('/flags/by.svg');
        expect(flag.alt).toBe('Беларусь');
        expect(flag.title).toBe('Беларусь');

        const hintButton = fixture.nativeElement.querySelector('app-info-hint button') as HTMLButtonElement;

        expect(hintButton.getAttribute('aria-label')).toBe('Данные анонимного автора');

        const trigger = fixture.nativeElement.querySelector('app-info-hint .info-hint__trigger') as HTMLElement;

        trigger.dispatchEvent(new MouseEvent('mouseenter'));
        await vi.waitFor(() => {
            fixture.detectChanges();
            expect(document.querySelector('tui-hint')?.textContent).toContain('Firefox');
        });
        await vi.waitFor(() => {
            fixture.detectChanges();
            expect(document.querySelector('tui-hint')?.textContent).toContain('Example Hosting');
        });

        const info = document.querySelector('tui-hint') as HTMLElement;

        expect(info.textContent).toContain('1.2.3.4');
        expect(info.querySelector('a[href*="query=1.2.3.4"]')).toBeTruthy();
        expect(info.querySelector('a[href*="query=host.example"]')).toBeTruthy();
        expect(info.textContent).not.toContain('Беларусь');
        expect(info.textContent).toContain('Firefox');
        expect(info.textContent).toContain('Хостинг');
        expect(info.textContent).toContain('Tor');
        expect(info.textContent).toContain('Example Hosting');
        expect(info.textContent).toContain('64500');

        fixture.destroy();
    });

    it('quotes a message when replying', async () => {
        const fixture = TestBed.createComponent(Guestbook);

        await fixture.whenStable();
        fixture.detectChanges();

        const reply = [...(fixture.nativeElement.querySelectorAll('button') as NodeListOf<HTMLButtonElement>)].find(
            (button) => 'Ответить' === button.textContent?.trim(),
        );

        expect(reply?.hasAttribute('tuiLink')).toBe(true);

        reply?.click();
        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const textarea = fixture.nativeElement.querySelector('textarea[name="message"]') as HTMLTextAreaElement;

        expect(textarea.value).toContain('[quote=alice]Привет[/quote]');

        fixture.destroy();
    });

    it('loads the captcha only after the form is touched', async () => {
        configValue = { captcha: { enabled: true, siteKey: 'test' } };

        const fixture = TestBed.createComponent(Guestbook);

        await fixture.whenStable();
        fixture.detectChanges();

        expect(fixture.nativeElement.querySelector('app-captcha')).toBeNull();

        const form = fixture.nativeElement.querySelector('form') as HTMLFormElement;

        form.dispatchEvent(new Event('focusin', { bubbles: true }));
        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        expect(fixture.nativeElement.querySelector('app-captcha')).toBeTruthy();

        fixture.destroy();
    });

    it('resets the captcha after a failed submit', async () => {
        configValue = { captcha: { enabled: true, siteKey: 'test' } };
        create.mockRejectedValueOnce(new Error('fail'));

        const fixture = TestBed.createComponent(Guestbook);

        await fixture.whenStable();
        fixture.detectChanges();

        const form = fixture.nativeElement.querySelector('form') as HTMLFormElement;

        form.dispatchEvent(new Event('focusin', { bubbles: true }));
        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            message: { set(value: string): void };
            captchaToken: { set(value: string): void };
            submit(): Promise<void>;
        };

        component.message.set('Новое сообщение');
        component.captchaToken.set('token');
        await component.submit();

        expect(captcha.reset).toHaveBeenCalledWith(1);

        fixture.destroy();
    });

    it('puts administrator actions in the comment header menu', async () => {
        admin = true;

        const fixture = TestBed.createComponent(Guestbook);

        await fixture.whenStable();
        fixture.detectChanges();

        const comment = fixture.nativeElement.querySelector('.app-comment') as HTMLElement;
        const head = comment.querySelector('.app-comment__head') as HTMLElement;
        const actions = head.querySelector('.app-comment__actions') as HTMLElement;
        const trigger = actions.querySelector('app-action-menu > button') as HTMLButtonElement;

        expect(actions.textContent).toContain('Ответить');
        expect(trigger.getAttribute('aria-label')).toBe('Действия с сообщением');

        const component = fixture.componentInstance as unknown as {
            onMessageAction(item: { id: number; message: string }, action: string): void;
            onDeleteOpenChange(open: boolean): void;
            pendingDelete: { (): number | null };
        };

        component.onMessageAction({ id: 1, message: 'Привет' }, 'delete');

        expect(component.pendingDelete()).toBe(1);

        component.onDeleteOpenChange(false);

        expect(component.pendingDelete()).toBeNull();

        component.onMessageAction({ id: 1, message: 'Привет' }, 'edit');
        fixture.detectChanges();

        expect(comment.querySelector('.guestbook__edit')).not.toBeNull();
        expect(head.querySelector('app-action-menu')).toBeNull();

        fixture.destroy();
    });

    it('lets administrators edit and delete messages', async () => {
        admin = true;

        const fixture = TestBed.createComponent(Guestbook);

        await fixture.whenStable();
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            startEdit(item: { id: number; message: string }): void;
            editMessage: { set(value: string): void };
            saveEdit(id: number): Promise<void>;
            deleteMessage(id: number): Promise<void>;
        };

        component.startEdit({ id: 1, message: 'Привет' });
        component.editMessage.set(' Исправлено ');
        await component.saveEdit(1);

        expect(update).toHaveBeenCalledWith(1, { message: 'Исправлено' });

        await component.deleteMessage(1);

        expect(remove).toHaveBeenCalledWith(1);

        fixture.destroy();
    });
});
