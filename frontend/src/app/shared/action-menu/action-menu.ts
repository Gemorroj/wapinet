import { ChangeDetectionStrategy, Component, input, output, signal } from '@angular/core';
import { Params, RouterLink } from '@angular/router';
import { TuiButton, TuiDataList, TuiDropdown, TuiIcon } from '@taiga-ui/core';

export interface ActionMenuItem {
    readonly id: string;
    readonly label: string;
    readonly destructive?: boolean;
    readonly disabled?: boolean;
    readonly link?: string | readonly (string | number)[];
    readonly queryParams?: Params;
}

@Component({
    imports: [RouterLink, TuiButton, TuiDataList, TuiDropdown, TuiIcon],
    selector: 'app-action-menu',
    styleUrl: './action-menu.css',
    templateUrl: './action-menu.html',
    changeDetection: ChangeDetectionStrategy.OnPush,
})
export class ActionMenu {
    readonly items = input.required<readonly ActionMenuItem[]>();
    readonly label = input('Действия');
    readonly size = input<'xs' | 's'>('s');
    readonly disabled = input(false);
    readonly action = output<string>();

    protected readonly open = signal(false);

    protected select(id: string): void {
        this.open.set(false);
        this.action.emit(id);
    }

    protected close(): void {
        this.open.set(false);
    }
}
