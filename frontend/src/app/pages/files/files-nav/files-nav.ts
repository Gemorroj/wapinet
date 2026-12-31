import { Component, inject } from '@angular/core';
import { RouterLink, RouterLinkActive } from '@angular/router';

import { Auth } from '../../../core/auth/auth';

@Component({
    imports: [RouterLink, RouterLinkActive],
    selector: 'app-files-nav',
    styleUrl: './files-nav.css',
    templateUrl: './files-nav.html',
})
export class FilesNav {
    protected readonly auth = inject(Auth);
}
