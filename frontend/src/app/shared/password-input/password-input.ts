import { Component, effect, input, output, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { TuiButton, TuiHintDirective, TuiIcon, TuiInput } from '@taiga-ui/core';

@Component({
    imports: [FormsModule, TuiButton, TuiHintDirective, TuiIcon, TuiInput],
    selector: 'app-password-input',
    styleUrl: './password-input.css',
    templateUrl: './password-input.html',
})
export class PasswordInput {
    readonly label = input.required<string>();
    readonly name = input.required<string>();
    readonly value = input('');
    readonly valueChange = output<string>();
    readonly autocomplete = input('current-password');
    readonly maxlength = input<number | null>(null);
    readonly minlength = input<number | null>(null);
    readonly required = input(false);
    readonly disabled = input(false);
    readonly placeholder = input('');

    protected readonly visible = signal(false);

    constructor() {
        effect(() => {
            if (this.disabled()) {
                this.visible.set(false);
            }
        });
    }

    protected toggle(): void {
        this.visible.update((visible) => !visible);
    }
}
