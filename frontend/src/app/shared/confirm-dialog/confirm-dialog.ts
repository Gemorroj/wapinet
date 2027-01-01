import { ChangeDetectionStrategy, Component, input, output } from '@angular/core';
import { TuiButton, TuiDialog } from '@taiga-ui/core';

@Component({
    imports: [TuiButton, TuiDialog],
    selector: 'app-confirm-dialog',
    styleUrl: './confirm-dialog.css',
    templateUrl: './confirm-dialog.html',
    changeDetection: ChangeDetectionStrategy.OnPush,
})
export class ConfirmDialog {
    readonly open = input(false);
    readonly label = input.required<string>();
    readonly message = input.required<string>();
    readonly confirmLabel = input('Удалить');
    readonly destructive = input(true);
    readonly busy = input(false);
    readonly openChange = output<boolean>();
    readonly confirmed = output<void>();

    protected cancel(): void {
        if (!this.busy()) {
            this.openChange.emit(false);
        }
    }

    protected confirm(): void {
        if (!this.busy()) {
            this.confirmed.emit();
        }
    }
}
