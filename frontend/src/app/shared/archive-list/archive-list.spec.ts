import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { WA_IS_MOBILE } from '@ng-web-apis/platform';
import { TuiRoot, provideTaiga, tuiHintOptionsProvider } from '@taiga-ui/core';

import { ArchiveEntryView, ArchiveList } from './archive-list';

@Component({
    imports: [ArchiveList, TuiRoot],
    template: `<tui-root><app-archive-list [entries]="entries" (entryAction)="downloads.push($event)" /></tui-root>`,
})
class TestHost {
    readonly entries: ArchiveEntryView[] = [{ path: 'file.txt', size: 10, isDirectory: false, isEncrypted: false }];
    readonly downloads: ArchiveEntryView[] = [];
}

@Component({
    imports: [ArchiveList, TuiRoot],
    template: `<tui-root><app-archive-list [entries]="entries" [showDelete]="true" (deleteEntry)="deleted.push($event)" /></tui-root>`,
})
class DeleteHost {
    readonly entries: ArchiveEntryView[] = [{ path: 'file.txt', size: 10, isDirectory: false, isEncrypted: false }];
    readonly deleted: ArchiveEntryView[] = [];
}

describe('ArchiveList', () => {
    let isMobile = false;

    beforeEach(async () => {
        isMobile = false;

        await TestBed.configureTestingModule({
            imports: [ArchiveList, TestHost],
            providers: [provideTaiga(), tuiHintOptionsProvider({ showDelay: 0, hideDelay: 0 }), { provide: WA_IS_MOBILE, useFactory: () => isMobile }],
        }).compileComponents();
    });

    it('renders a tree with a summary and emits downloads', () => {
        const fixture = TestBed.createComponent(ArchiveList);
        const entries: ArchiveEntryView[] = [
            { path: 'docs', size: 0, isDirectory: true, isEncrypted: false },
            { path: 'docs/guide.pdf', size: 601, isDirectory: false, isEncrypted: false },
            { path: 'readme.txt', size: 81, isDirectory: false, isEncrypted: false },
        ];
        const downloads: ArchiveEntryView[] = [];

        fixture.componentRef.setInput('entries', entries);
        fixture.componentInstance.entryAction.subscribe((entry) => downloads.push(entry));
        fixture.detectChanges();

        const text = fixture.nativeElement.textContent as string;

        expect(text).toContain('2 файла');
        expect(text).toContain('1 папка');
        expect(text).toContain('682 Б');
        expect(text).toContain('guide.pdf');
        expect(text).toContain('readme.txt');
        expect(fixture.nativeElement.querySelectorAll('.archive-list__row')).toHaveLength(3);

        const buttons = fixture.nativeElement.querySelectorAll('button') as NodeListOf<HTMLButtonElement>;

        expect(buttons).toHaveLength(2);
        buttons[0].click();
        expect(downloads).toHaveLength(1);
        expect(downloads[0].path).toBe('docs/guide.pdf');
    });

    it('puts row deletion into the action menu', async () => {
        const fixture = TestBed.createComponent(DeleteHost);

        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const trigger = fixture.nativeElement.querySelector('app-action-menu > button') as HTMLButtonElement;

        expect(trigger.getAttribute('aria-label')).toBe('Действия');

        trigger.click();
        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const option = [...document.querySelectorAll('button[tuiOption]')].find((item) => item.textContent?.includes('Удалить')) as
            HTMLButtonElement | undefined;

        expect(option).toBeDefined();
        option?.click();
        fixture.detectChanges();

        expect(fixture.componentInstance.deleted).toHaveLength(1);
        fixture.destroy();
    });

    it('can hide downloads and shows an empty state', () => {
        const fixture = TestBed.createComponent(ArchiveList);

        fixture.componentRef.setInput('entries', []);
        fixture.detectChanges();

        expect(fixture.nativeElement.textContent).toContain('Архив пуст.');

        fixture.componentRef.setInput('entries', [{ path: 'file.txt', size: 10, isDirectory: false, isEncrypted: false }]);
        fixture.componentRef.setInput('showAction', false);
        fixture.detectChanges();

        expect(fixture.nativeElement.querySelectorAll('button')).toHaveLength(0);
    });

    it('shows the action hint on longtap on mobile and keeps click working', async () => {
        isMobile = true;

        const fixture = TestBed.createComponent(TestHost);

        fixture.detectChanges();
        await fixture.whenStable();
        fixture.detectChanges();

        const button = fixture.nativeElement.querySelector('.archive-list__row button') as HTMLButtonElement;

        expect(button.getAttribute('aria-label')).toBe('Скачать');

        button.dispatchEvent(new MouseEvent('contextmenu', { bubbles: true, cancelable: true, clientX: 0, clientY: 0 }));
        await vi.waitFor(() => {
            fixture.detectChanges();
            expect(document.querySelector('tui-hint')?.textContent).toContain('Скачать');
        });

        button.click();
        expect(fixture.componentInstance.downloads).toHaveLength(1);
        fixture.destroy();
    });
});
