import { Component, computed, input, output, signal } from '@angular/core';
import { TuiButton, TuiDataList, TuiDropdown, TuiIcon } from '@taiga-ui/core';

export interface SortOption<T extends string = string> {
    readonly value: T;
    readonly label: string;
}

@Component({
    imports: [TuiButton, TuiDataList, TuiDropdown, TuiIcon],
    selector: 'app-sort-menu',
    styleUrl: './sort-menu.css',
    templateUrl: './sort-menu.html',
})
export class SortMenu {
    readonly options = input.required<readonly SortOption[]>();
    readonly value = input.required<string>();
    readonly valueChange = output<string>();

    protected readonly open = signal(false);
    protected readonly label = computed(() => this.options().find((option) => option.value === this.value())?.label ?? '');

    protected select(option: SortOption): void {
        this.valueChange.emit(option.value);
        this.open.set(false);
    }
}
