import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';

import { Materials } from './materials';

describe('Materials', () => {
    beforeEach(async () => {
        await TestBed.configureTestingModule({
            imports: [Materials],
            providers: [provideRouter([]), provideTaiga()],
        }).compileComponents();
    });

    it('renders books and video courses without VK Team', () => {
        const fixture = TestBed.createComponent(Materials);

        fixture.detectChanges();

        const links = Array.from(fixture.nativeElement.querySelectorAll('app-link-grid a') as NodeListOf<HTMLAnchorElement>);
        const hrefs = links.map((link) => link.getAttribute('href'));
        const icons = fixture.nativeElement.querySelectorAll('.link-grid__icon');
        const text = fixture.nativeElement.textContent as string;

        expect(text).toContain('Учебники, курсы и ссылки');
        expect(text).toContain('Учебники и справочники');
        expect(text).toContain('PHP мануал');
        expect(text).toContain('Refactoring Guru');
        expect(text).toContain('Stitcher.io');
        expect(text).toContain('PHP-FIG PSR');
        expect(text).toContain('Видео-курсы');
        expect(text).toContain('Полезные ссылки');
        expect(text).toContain('externals.io');
        expect(text).toContain('3v4l.org');
        expect(text).toContain('regex101');
        expect(text).toContain('Packagist');
        expect(text).toContain('php/php-src');
        expect(text).toContain('PHPSandbox Play');
        expect(text).toContain('OTUS');
        expect(text).not.toContain('VK Team');
        expect(links).toHaveLength(36);
        expect(icons).toHaveLength(22);
        expect(hrefs).toContain('https://php.net/manual/ru/');
        expect(hrefs).toContain('https://www.php-fig.org/psr/');
        expect(hrefs).toContain('https://externals.io/');
        expect(hrefs).toContain('https://3v4l.org/');
        expect(hrefs).toContain('https://regex101.com/');
        expect(hrefs).toContain('https://packagist.org/');
        expect(hrefs).toContain('https://github.com/php/php-src');
        expect(hrefs).toContain('https://play.phpsandbox.io/');
        expect(hrefs).toContain('https://refactoring.guru/ru/design-patterns/php');
        expect(hrefs).toContain('https://stitcher.io/');
        expect(hrefs).toContain('https://vkvideo.ru/@otusru');
        expect(hrefs).toContain('https://www.youtube.com/@otus_education');
        expect(hrefs).toContain('https://vkvideo.ru/@highloadconference');
        expect(hrefs).toContain('https://vkvideo.ru/@codefest');
        expect(hrefs).toContain('https://vkvideo.ru/@habr');
        expect(hrefs).toContain('https://vkvideo.ru/@postgrespro');
        expect(hrefs).toContain('https://www.youtube.com/channel/UCawnwMqZ6JeoSiEhrS6X69A');
        expect(hrefs).toContain('https://vkvideo.ru/@avitotech');
        expect(hrefs).toContain('https://www.youtube.com/@AvitoTech');
        expect(hrefs).toContain('https://vkvideo.ru/@yegor256news');
        expect(hrefs).toContain('https://www.youtube.com/@yegor256');
        expect(hrefs).toContain('https://vkvideo.ru/@orgprog/all');
        expect(hrefs).toContain('https://www.youtube.com/@mokevnin');
        expect(hrefs).toContain('https://vkvideo.ru/@yandex4developers');
        expect(hrefs).toContain('https://www.youtube.com/@YandexforDevelopers');
        expect(hrefs).toContain('https://www.youtube.com/@YandexforBackend');
        expect(hrefs).toContain('https://vkvideo.ru/@yandex_education');
        expect(hrefs).toContain('https://www.youtube.com/@Education_Yandex');
        expect(hrefs).not.toContain('https://www.youtube.com/channel/UCmqEpAsQMcsYaeef4qgECvQ');
        expect(hrefs).not.toContain('https://www.youtube.com/channel/UC7lx9TaV-jL6vhZyokIJ6NQ');
    });
});
