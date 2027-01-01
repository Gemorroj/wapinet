import { Component, OnInit, computed, inject, input, output, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { TuiDropdown, TuiInput, TuiNotificationDirective, TuiTextfield, tuiItemsHandlersProvider } from '@taiga-ui/core';
import { TuiDataListWrapper } from '@taiga-ui/kit/components/data-list-wrapper';
import { TuiSelect } from '@taiga-ui/kit/components/select';
import { TuiChevron } from '@taiga-ui/kit/directives/chevron';

import { AppConfigService } from '../../core/app-config';
import { countryFlagUrl } from '../../core/browser/country-flag';
import { describeError } from '../../core/api/problem-details';
import { BbcodeEditor } from '../bbcode-editor/bbcode-editor';
import { Select, SelectOption } from '../select/select';

export type UserSex = '' | 'm' | 'f';

export interface UserProfileFieldsValue {
    readonly sex: UserSex;
    readonly birthday: string;
    readonly timezone: string;
    readonly country: string;
    readonly vk: string;
    readonly info: string;
}

export const EMPTY_USER_PROFILE_FIELDS: UserProfileFieldsValue = {
    sex: '',
    birthday: '',
    timezone: '',
    country: '',
    vk: '',
    info: '',
};

@Component({
    imports: [BbcodeEditor, FormsModule, Select, TuiChevron, TuiDataListWrapper, TuiDropdown, TuiInput, TuiNotificationDirective, TuiSelect, TuiTextfield],
    providers: [
        tuiItemsHandlersProvider<SelectOption>({
            stringify: signal((item) => item.label),
            identityMatcher: signal((first, second) => first.value === second.value),
        }),
    ],
    selector: 'app-user-profile-fields',
    styleUrl: './user-profile-fields.css',
    templateUrl: './user-profile-fields.html',
})
export class UserProfileFields implements OnInit {
    private readonly appConfig = inject(AppConfigService);

    readonly value = input.required<UserProfileFieldsValue>();
    readonly valueChange = output<UserProfileFieldsValue>();

    protected readonly flagUrl = countryFlagUrl;
    protected readonly error = signal<string | null>(null);
    protected readonly sexOptions: readonly SelectOption<UserSex>[] = [
        { value: '', label: 'Не указан' },
        { value: 'm', label: 'Мужской' },
        { value: 'f', label: 'Женский' },
    ];
    protected readonly countryOptions = signal<SelectOption[]>([{ value: '', label: 'Не указана' }]);
    protected readonly timezoneOptions = signal<SelectOption[]>([{ value: '', label: 'Не указан' }]);

    protected readonly country = computed(() => this.findOption(this.countryOptions(), this.value().country));

    async ngOnInit(): Promise<void> {
        try {
            const config = await this.appConfig.load();

            this.countryOptions.set([{ value: '', label: 'Не указана' }, ...config.countries.map((country) => ({ value: country.code, label: country.name }))]);
            this.timezoneOptions.set([
                { value: '', label: 'Не указан' },
                ...config.timezones.map((timezone) => ({ value: timezone.id, label: timezone.name })),
            ]);
        } catch (error) {
            this.error.set(describeError(error));
        }
    }

    protected setCountry(value: SelectOption): void {
        this.patch({ country: value.value });
    }

    protected patch(values: Partial<UserProfileFieldsValue>): void {
        this.valueChange.emit({ ...this.value(), ...values });
    }

    private findOption<T extends string>(options: readonly SelectOption<T>[], value: string): SelectOption<T> {
        return options.find((option) => option.value === value) ?? options[0];
    }
}
