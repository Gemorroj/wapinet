import { CdkDragDrop, DragDropModule, moveItemInArray } from '@angular/cdk/drag-drop';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import {
    TuiButton,
    TuiCell,
    TuiDialog,
    TuiHintDirective,
    TuiIcon,
    TuiInput,
    TuiLoader,
    TuiNotificationDirective,
    TuiTextfield,
    TuiTitle,
} from '@taiga-ui/core';

import { ForumResponse } from '../../../api/generated/models';
import { describeError } from '../../../core/api/problem-details';
import { ForumApi } from '../../../core/api/forum-api';
import { ActionMenu, ActionMenuItem } from '../../../shared/action-menu/action-menu';
import { Breadcrumb, Breadcrumbs } from '../../../shared/breadcrumbs/breadcrumbs';
import { ConfirmDialog } from '../../../shared/confirm-dialog/confirm-dialog';
import { FormatNumberPipe } from '../../../shared/format-number/format-number.pipe';

@Component({
    imports: [
        ActionMenu,
        Breadcrumbs,
        ConfirmDialog,
        DragDropModule,
        FormatNumberPipe,
        FormsModule,
        RouterLink,
        TuiButton,
        TuiCell,
        TuiDialog,
        TuiHintDirective,
        TuiIcon,
        TuiInput,
        TuiLoader,
        TuiNotificationDirective,
        TuiTextfield,
        TuiTitle,
    ],
    selector: 'app-admin-forum-list',
    styleUrl: './forums.css',
    templateUrl: './forums.html',
})
export class AdminForumList implements OnInit {
    private readonly forumApi = inject(ForumApi);

    protected readonly breadcrumbs: Breadcrumb[] = [{ label: 'Главная', link: '/' }, { label: 'Админка', link: '/admin' }, { label: 'Форум' }];
    protected readonly items = signal<ForumResponse[]>([]);
    protected readonly loading = signal(false);
    protected readonly saving = signal(false);
    protected readonly savingOrder = signal(false);
    protected readonly error = signal<string | null>(null);
    protected readonly notice = signal<string | null>(null);
    protected readonly editorOpen = signal(false);
    protected readonly editingId = signal<number | null>(null);
    protected readonly name = signal('');
    protected readonly description = signal('');
    protected readonly formError = signal<string | null>(null);
    protected readonly pendingDelete = signal<number | null>(null);
    protected readonly deleting = signal(false);
    protected readonly rowActions: readonly ActionMenuItem[] = [
        { id: 'edit', label: 'Редактировать' },
        { id: 'delete', label: 'Удалить', destructive: true },
    ];

    ngOnInit(): void {
        void this.load();
    }

    protected openCreate(): void {
        this.editingId.set(null);
        this.name.set('');
        this.description.set('');
        this.formError.set(null);
        this.editorOpen.set(true);
    }

    protected edit(item: ForumResponse): void {
        this.editingId.set(item.id);
        this.name.set(item.name);
        this.description.set(item.description ?? '');
        this.formError.set(null);
        this.editorOpen.set(true);
    }

    protected closeEditor(open: boolean): void {
        this.editorOpen.set(open);

        if (!open) {
            this.resetEditor();
        }
    }

    protected resetEditor(): void {
        this.editorOpen.set(false);
        this.editingId.set(null);
        this.name.set('');
        this.description.set('');
        this.formError.set(null);
    }

    protected async save(): Promise<void> {
        const name = this.name().trim();

        if ('' === name) {
            this.formError.set('Укажите название раздела.');
            return;
        }

        this.saving.set(true);
        this.formError.set(null);
        this.error.set(null);
        this.notice.set(null);

        try {
            const body = {
                name,
                description: this.description().trim() || null,
            };
            const id = this.editingId();

            if (null === id) {
                await this.forumApi.adminCreateForum(body);
                this.notice.set('Раздел создан.');
            } else {
                await this.forumApi.adminUpdateForum(id, body);
                this.notice.set('Раздел обновлён.');
            }

            this.resetEditor();
            await this.load();
        } catch (error) {
            this.formError.set(describeError(error));
        } finally {
            this.saving.set(false);
        }
    }

    protected onRowAction(item: ForumResponse, action: string): void {
        if ('edit' === action) {
            this.edit(item);
        } else if ('delete' === action) {
            this.pendingDelete.set(item.id);
        }
    }

    protected drop(event: CdkDragDrop<ForumResponse[]>): void {
        if (event.previousIndex !== event.currentIndex) {
            void this.reorder(event.previousIndex, event.currentIndex);
        }
    }

    protected onHandleKeydown(event: Event, item: ForumResponse): void {
        if (!(event instanceof KeyboardEvent)) {
            return;
        }

        const offset = 'ArrowUp' === event.key ? -1 : 'ArrowDown' === event.key ? 1 : 0;

        if (0 === offset) {
            return;
        }

        event.preventDefault();
        void this.moveItem(item, offset);
    }

    protected async moveItem(item: ForumResponse, offset: number): Promise<void> {
        const index = this.items().findIndex((candidate) => candidate.id === item.id);
        const target = index + offset;

        if (index < 0 || target < 0 || target >= this.items().length) {
            return;
        }

        await this.reorder(index, target);
    }

    protected onDeleteOpenChange(open: boolean): void {
        if (!open) {
            this.pendingDelete.set(null);
        }
    }

    protected async confirmPendingDelete(): Promise<void> {
        const id = this.pendingDelete();

        if (null !== id) {
            await this.remove(id);
        }
    }

    protected async remove(id: number): Promise<void> {
        this.deleting.set(true);
        this.error.set(null);
        this.notice.set(null);

        try {
            await this.forumApi.adminDeleteForum(id);

            if (this.editingId() === id) {
                this.resetEditor();
            }

            this.notice.set('Раздел удалён.');
            await this.load();
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.deleting.set(false);
            this.pendingDelete.set(null);
        }
    }

    private async reorder(from: number, to: number): Promise<void> {
        if (this.savingOrder()) {
            return;
        }

        const previous = this.items();
        const next = [...previous];

        moveItemInArray(next, from, to);
        this.items.set(next.map((item, index) => ({ ...item, position: index })));
        this.savingOrder.set(true);
        this.error.set(null);

        try {
            await this.forumApi.adminReorderForums(next.map((item) => item.id));
        } catch (error) {
            this.items.set(previous);
            this.error.set(describeError(error));
        } finally {
            this.savingOrder.set(false);
        }
    }

    private async load(): Promise<void> {
        this.loading.set(true);
        this.error.set(null);

        try {
            this.items.set((await this.forumApi.forums()).items);
        } catch (error) {
            this.error.set(describeError(error));
        } finally {
            this.loading.set(false);
        }
    }
}
