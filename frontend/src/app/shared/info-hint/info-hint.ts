import { ChangeDetectionStrategy, Component, ViewChild, computed, input, output, signal } from '@angular/core';
import { TuiHintDirective, TuiHintHover, TuiIcon } from '@taiga-ui/core';
import { PolymorpheusContent } from '@taiga-ui/polymorpheus';

@Component({
    changeDetection: ChangeDetectionStrategy.OnPush,
    imports: [TuiHintDirective, TuiIcon],
    selector: 'app-info-hint',
    styleUrl: './info-hint.css',
    templateUrl: './info-hint.html',
})
export class InfoHint {
    private static nextId = 0;

    readonly text = input<string>();
    readonly content = input<PolymorpheusContent | null>(null);
    readonly label = input<string>('Источник данных');
    readonly shown = output<boolean>();

    @ViewChild('trigger', { read: TuiHintHover })
    private hintHover?: TuiHintHover;

    private readonly hintVisible = signal(false);
    private focusOpened = false;

    protected readonly hintContent = computed<PolymorpheusContent>(() => this.content() ?? this.text() ?? '');
    protected readonly descriptionId = `info-hint-description-${++InfoHint.nextId}`;

    protected onFocus(): void {
        this.focusOpened = true;
        this.open();
    }

    protected onBlur(): void {
        this.focusOpened = false;
        this.close();
    }

    protected onClick(event: MouseEvent): void {
        if (event.target !== event.currentTarget && 0 !== event.detail) {
            return;
        }

        if (0 !== event.detail && this.focusOpened) {
            this.focusOpened = false;

            return;
        }

        this.focusOpened = false;
        this.toggle();
    }

    protected onEscape(event: Event): void {
        event.preventDefault();
        event.stopPropagation();
        this.focusOpened = false;
        this.close();
    }

    protected onVisible(visible: boolean): void {
        this.hintVisible.set(visible);
        this.shown.emit(visible);
    }

    private toggle(): void {
        this.hintHover?.toggle(!this.hintVisible());
    }

    private open(): void {
        this.hintHover?.toggle(true);
    }

    private close(): void {
        this.hintHover?.toggle(false);
    }
}
