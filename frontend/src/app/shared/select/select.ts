import { Component, computed, input, output, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { TuiDropdown, TuiInput, TuiTextfield, tuiItemsHandlersProvider } from '@taiga-ui/core';
import { TuiDataListWrapper } from '@taiga-ui/kit/components/data-list-wrapper';
import { TuiSelect } from '@taiga-ui/kit/components/select';
import { TuiChevron } from '@taiga-ui/kit/directives/chevron';

export interface SelectOption<T extends string | number | null = string> {
    readonly value: T;
    readonly label: string;
}

@Component({
    imports: [FormsModule, TuiChevron, TuiDataListWrapper, TuiDropdown, TuiInput, TuiSelect, TuiTextfield],
    providers: [
        tuiItemsHandlersProvider<SelectOption<string | number | null>>({
            stringify: signal((item) => item.label),
            identityMatcher: signal((first, second) => first.value === second.value),
        }),
    ],
    selector: 'app-select',
    styleUrl: './select.css',
    templateUrl: './select.html',
})
export class Select<T extends string | number | null = string> {
    readonly label = input.required<string>();
    readonly options = input.required<readonly SelectOption<T>[]>();
    readonly value = input.required<T>();
    readonly valueChange = output<T>();
    readonly name = input<string | null>(null);
    readonly disabled = input(false);

    protected readonly selected = computed(() => this.options().find((option) => option.value === this.value()) ?? null);

    protected select(option: SelectOption<T> | null): void {
        if (null !== option) {
            this.valueChange.emit(option.value);
        }
    }
}
