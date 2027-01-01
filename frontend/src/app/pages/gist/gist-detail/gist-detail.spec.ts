import { TestBed } from '@angular/core/testing';
import { By } from '@angular/platform-browser';
import { ActivatedRoute, convertToParamMap, provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';
import { BehaviorSubject } from 'rxjs';

import { GistsApi } from '../../../core/api/gists-api';
import { ActionMenu } from '../../../shared/action-menu/action-menu';
import { GistDetail } from './gist-detail';

describe('GistDetail', () => {
    const show = vi.fn().mockResolvedValue({
        id: 1,
        subject: 'Первая запись',
        body: '[b]Текст[/b]',
        bodyHtml: '<strong>Текст</strong>',
        createdAt: '2026-01-01T12:00:00+00:00',
        updatedAt: null,
        user: { id: 1, username: 'alice' },
        avatarUrl: 'https://gravatar.com/avatar/1',
        isOnline: false,
        canEdit: true,
        canDelete: true,
    });
    const params = new BehaviorSubject(convertToParamMap({ id: '1' }));
    const route = { paramMap: params.asObservable() };

    beforeEach(async () => {
        show.mockClear();
        params.next(convertToParamMap({ id: '1' }));

        await TestBed.configureTestingModule({
            imports: [GistDetail],
            providers: [{ provide: GistsApi, useValue: { show } }, provideRouter([]), { provide: ActivatedRoute, useValue: route }, provideTaiga()],
        }).compileComponents();
    });

    it('renders a blog post', async () => {
        const fixture = TestBed.createComponent(GistDetail);

        await fixture.whenStable();
        fixture.detectChanges();

        expect(show).toHaveBeenCalledWith(1);
        expect(fixture.nativeElement.textContent).toContain('Первая запись');
        expect(fixture.nativeElement.querySelector('.gist-detail__content')?.textContent).toContain('Текст');

        fixture.destroy();
    });

    it('puts edit and delete actions into the header menu', async () => {
        const fixture = TestBed.createComponent(GistDetail);

        await fixture.whenStable();
        fixture.detectChanges();

        const element = fixture.nativeElement as HTMLElement;
        const head = element.querySelector('.app-comment__head') as HTMLElement;
        const trigger = head.querySelector('app-action-menu > button') as HTMLButtonElement;
        const menu = fixture.debugElement.query(By.directive(ActionMenu)).componentInstance as ActionMenu;

        expect(trigger.getAttribute('aria-label')).toBe('Действия с записью');
        expect(menu.items().map((item) => item.label)).toEqual(['Редактировать', 'Удалить']);
        expect(menu.items()[0].link).toEqual(['/gist/edit', 1]);
        expect(menu.items()[1].destructive).toBe(true);

        const component = fixture.componentInstance as unknown as {
            onAction(action: string): void;
            pendingDelete: { (): boolean };
        };

        component.onAction('delete');

        expect(component.pendingDelete()).toBe(true);

        fixture.destroy();
    });
});
