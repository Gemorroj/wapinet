import { ChangeDetectionStrategy, Component, computed, input, output } from '@angular/core';
import { TuiHintDirective, TuiIcon } from '@taiga-ui/core';
import { PolymorpheusContent } from '@taiga-ui/polymorpheus';

@Component({
    changeDetection: ChangeDetectionStrategy.OnPush,
    imports: [TuiHintDirective, TuiIcon],
    selector: 'app-info-hint',
    styleUrl: './info-hint.css',
    templateUrl: './info-hint.html',
})
export class InfoHint {
    readonly text = input<string>();
    readonly content = input<PolymorpheusContent | null>(null);
    readonly label = input<string>('Источник данных');
    readonly shown = output<boolean>();
    protected readonly hintContent = computed<PolymorpheusContent>(() => this.content() ?? this.text() ?? '');
}
