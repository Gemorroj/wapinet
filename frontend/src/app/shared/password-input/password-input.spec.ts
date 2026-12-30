import { TestBed } from '@angular/core/testing';
import { provideTaiga } from '@taiga-ui/core';

import { PasswordInput } from './password-input';

describe('PasswordInput', () => {
    beforeEach(async () => {
        await TestBed.configureTestingModule({
            imports: [PasswordInput],
            providers: [provideTaiga()],
        }).compileComponents();
    });

    it('toggles visibility and emits the value', async () => {
        const fixture = TestBed.createComponent(PasswordInput);
        const changed = vi.fn();

        fixture.componentRef.setInput('label', 'Пароль');
        fixture.componentRef.setInput('name', 'password');
        fixture.componentInstance.valueChange.subscribe(changed);
        fixture.detectChanges();

        const input = fixture.nativeElement.querySelector('input[name="password"]') as HTMLInputElement;
        const toggle = fixture.nativeElement.querySelector('button[aria-label="Показать пароль"]') as HTMLButtonElement;

        expect(input.type).toBe('password');
        expect(input.autocomplete).toBe('current-password');

        toggle.click();
        fixture.detectChanges();

        expect(input.type).toBe('text');
        expect(fixture.nativeElement.querySelector('button[aria-label="Скрыть пароль"]')).toBeTruthy();

        input.value = 'secret';
        input.dispatchEvent(new Event('input'));
        fixture.detectChanges();

        expect(changed).toHaveBeenCalledWith('secret');
        fixture.destroy();
    });

    it('disables the field and hides the visible state', async () => {
        const fixture = TestBed.createComponent(PasswordInput);

        fixture.componentRef.setInput('label', 'Пароль');
        fixture.componentRef.setInput('name', 'password');
        fixture.componentRef.setInput('disabled', true);
        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const input = fixture.nativeElement.querySelector('input[name="password"]') as HTMLInputElement;
        const toggle = fixture.nativeElement.querySelector('button[aria-label="Показать пароль"]') as HTMLButtonElement;

        expect(input.disabled).toBe(true);
        expect(toggle.disabled).toBe(true);
        fixture.destroy();
    });
});
