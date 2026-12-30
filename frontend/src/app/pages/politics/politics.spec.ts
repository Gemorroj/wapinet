import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';

import { Politics } from './politics';

describe('Politics', () => {
    beforeEach(async () => {
        await TestBed.configureTestingModule({
            imports: [Politics],
            providers: [provideRouter([]), provideTaiga()],
        }).compileComponents();
    });

    it('renders political channels with platform links', () => {
        const fixture = TestBed.createComponent(Politics);

        fixture.detectChanges();

        const links = [...fixture.nativeElement.querySelectorAll('.app-grid a')] as HTMLAnchorElement[];
        const hrefs = links.map((link) => link.getAttribute('href'));
        const icons = fixture.nativeElement.querySelectorAll('.link-grid__icon');

        expect(fixture.nativeElement.textContent).toContain('Политика');
        expect(links).toHaveLength(21);
        expect(icons).toHaveLength(21);
        expect(hrefs).toContain('https://t.me/s/ghost_of_novorossia');
        expect(hrefs).toContain('https://max.ru/channel_ghost_of_novorossia');
        expect(hrefs).toContain('https://t.me/ramzayiegokomanda');
        expect(hrefs).toContain('https://max.ru/ramzayiegokomanda');
        expect(hrefs).toContain('https://t.me/zakharprilepin');
        expect(hrefs).toContain('https://max.ru/prilepin_official');
        expect(hrefs).toContain('https://t.me/imaxairu');
        expect(hrefs).toContain('https://max.ru/imaxairu');
        expect(hrefs).toContain('https://t.me/egoryakovleff');
        expect(hrefs).toContain('https://max.ru/dighistory');
        expect(hrefs).toContain('https://t.me/s/filatovcorr');
        expect(hrefs).not.toContain('https://max.ru/filatovcorr');
        expect(links.every((link) => link.getAttribute('target') === '_blank')).toBe(true);
        expect(links.every((link) => link.getAttribute('rel') === 'noopener noreferrer')).toBe(true);
    });
});
