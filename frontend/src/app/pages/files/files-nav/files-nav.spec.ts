import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';

import { Auth } from '../../../core/auth/auth';
import { FilesNav } from './files-nav';

describe('FilesNav', () => {
    let admin = false;
    const auth = { isAdmin: () => admin };

    beforeEach(async () => {
        admin = false;

        await TestBed.configureTestingModule({
            imports: [FilesNav],
            providers: [{ provide: Auth, useValue: auth }, provideRouter([])],
        }).compileComponents();
    });

    it('renders links to every file section', () => {
        const fixture = TestBed.createComponent(FilesNav);
        fixture.detectChanges();

        const links = Array.from(fixture.nativeElement.querySelectorAll('a') as NodeListOf<HTMLAnchorElement>);

        expect(links.map((link) => [link.textContent?.trim(), link.getAttribute('href')])).toEqual([
            ['Теги', '/files/tags'],
            ['Категории', '/files/categories'],
            ['Статистика', '/files/statistic'],
            ['Информация', '/files/information'],
        ]);
    });

    it('shows the hidden files link to admins', () => {
        admin = true;

        const fixture = TestBed.createComponent(FilesNav);
        fixture.detectChanges();

        const link = fixture.nativeElement.querySelector('a[href="/files/hidden"]') as HTMLAnchorElement;

        expect(link.textContent?.trim()).toBe('Скрытые');
    });
});
