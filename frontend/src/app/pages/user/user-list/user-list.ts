import { Component, input, output } from '@angular/core';
import { RouterLink } from '@angular/router';
import { TuiCell, TuiLink, TuiNotificationDirective, TuiTitle } from '@taiga-ui/core';

import { UserListItem } from '../../../api/generated/models';
import { UserAvatar } from '../../../shared/user-avatar/user-avatar';

@Component({
    imports: [RouterLink, TuiCell, TuiLink, TuiNotificationDirective, TuiTitle, UserAvatar],
    selector: 'app-user-list',
    templateUrl: './user-list.html',
})
export class UserList {
    readonly items = input.required<UserListItem[]>();
    readonly loading = input(false);
    readonly emptyText = input('Пользователей нет.');
    readonly emptyActionLabel = input<string | null>(null);
    readonly emptyAction = output<void>();
}
