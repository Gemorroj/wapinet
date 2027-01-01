import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';

import { AdminShell } from './admin-shell';

describe('AdminShell', () => {
    it('renders administration navigation', async () => {
        await TestBed.configureTestingModule({
            imports: [AdminShell],
            providers: [provideRouter([]), provideTaiga()],
        }).compileComponents();

        const fixture = TestBed.createComponent(AdminShell);

        fixture.detectChanges();

        const anchors = fixture.nativeElement.querySelectorAll('.admin-shell__nav a') as NodeListOf<HTMLAnchorElement>;
        const links = Array.from(anchors).map((link) => link.textContent?.trim());

        expect(links).toEqual(['Мониторинг', 'Новости', 'Форум', 'Пользователи']);
    });
});
