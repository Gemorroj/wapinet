import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';

import { FileInformation } from './information';
import { Auth } from '../../../core/auth/auth';

describe('FileInformation', () => {
    beforeEach(async () => {
        await TestBed.configureTestingModule({
            imports: [FileInformation],
            providers: [{ provide: Auth, useValue: { isAdmin: () => false } }, provideRouter([]), provideTaiga()],
        }).compileComponents();
    });

    it('renders the user agreement', () => {
        const fixture = TestBed.createComponent(FileInformation);

        fixture.detectChanges();

        const text = fixture.nativeElement.textContent;

        expect(text).toContain('Запрещается');
        expect(text).toContain('Права на информацию');
        expect(text).toContain('Ответственность');
        expect(text).toContain('Хранение файлов');
        expect(text).toContain('Конфиденциальность');
    });

    it('links the abuse email', () => {
        const fixture = TestBed.createComponent(FileInformation);

        fixture.detectChanges();

        expect(fixture.nativeElement.querySelector('a[href="mailto:wapinet@mail.ru"]')).not.toBeNull();
    });
});
