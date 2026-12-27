import { Component } from '@angular/core';
import { RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { TuiLink } from '@taiga-ui/core';
import { TuiTabs } from '@taiga-ui/kit/components/tabs';

@Component({
    imports: [RouterLink, RouterLinkActive, RouterOutlet, TuiLink, TuiTabs],
    selector: 'app-admin-shell',
    styleUrl: './admin-shell.css',
    templateUrl: './admin-shell.html',
})
export class AdminShell {}
