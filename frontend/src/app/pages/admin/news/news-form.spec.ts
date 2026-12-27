import { TestBed } from '@angular/core/testing';
import { ActivatedRoute, Router, convertToParamMap, provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';

import { NewsApi } from '../../../core/api/news-api';
import { AdminNewsForm } from './news-form';

describe('AdminNewsForm', () => {
    const api = {
        show: vi.fn(),
        create: vi.fn(),
        update: vi.fn(),
    };

    async function configure(returnUrl = '', params: Record<string, string> = {}): Promise<void> {
        vi.resetAllMocks();
        api.create.mockResolvedValue({ id: 1, subject: 'Заголовок', body: 'Текст', bodyHtml: '<p>Текст</p>', createdAt: '2026-01-01T00:00:00Z' });

        await TestBed.configureTestingModule({
            imports: [AdminNewsForm],
            providers: [
                { provide: NewsApi, useValue: api },
                provideRouter([]),
                {
                    provide: ActivatedRoute,
                    useValue: {
                        snapshot: {
                            paramMap: convertToParamMap(params),
                            queryParamMap: convertToParamMap('' === returnUrl ? {} : { returnUrl }),
                        },
                    },
                },
                provideTaiga(),
            ],
        }).compileComponents();
    }

    it('validates required fields', async () => {
        await configure();
        const fixture = TestBed.createComponent(AdminNewsForm);

        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as { save(): Promise<void> };

        await component.save();
        fixture.detectChanges();

        expect(api.create).not.toHaveBeenCalled();
        expect((fixture.nativeElement as HTMLElement).textContent).toContain('Укажите заголовок.');
    });

    it('shows an error and hides the form for an invalid id', async () => {
        await configure('', { id: 'invalid' });
        const fixture = TestBed.createComponent(AdminNewsForm);

        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as { save(): Promise<void> };

        await component.save();
        fixture.detectChanges();

        expect(api.create).not.toHaveBeenCalled();
        expect((fixture.nativeElement as HTMLElement).textContent).toContain('Новость не найдена.');
        expect(fixture.nativeElement.querySelector('form')).toBeNull();
    });

    it('creates a news item', async () => {
        await configure('/admin/news?page=2');
        const router = TestBed.inject(Router);

        vi.spyOn(router, 'navigateByUrl').mockResolvedValue(true);

        const fixture = TestBed.createComponent(AdminNewsForm);

        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            subject: { set(value: string): void };
            body: { set(value: string): void };
            save(): Promise<void>;
        };

        component.subject.set(' Заголовок ');
        component.body.set(' Текст ');
        await component.save();

        expect(api.create).toHaveBeenCalledWith({ subject: 'Заголовок', body: 'Текст' });
        expect(router.navigateByUrl).toHaveBeenCalledWith('/admin/news?page=2');
    });
});
