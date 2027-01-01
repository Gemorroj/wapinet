import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { provideTaiga } from '@taiga-ui/core';

import { ForumApi } from '../../../core/api/forum-api';
import { AdminForumList } from './forums';

describe('AdminForumList', () => {
    const forumApi = {
        forums: vi.fn(),
        adminCreateForum: vi.fn(),
        adminUpdateForum: vi.fn(),
        adminDeleteForum: vi.fn(),
        adminReorderForums: vi.fn(),
    };

    beforeEach(async () => {
        vi.resetAllMocks();
        forumApi.forums.mockResolvedValue({
            items: [
                { id: 1, name: 'PHP', description: 'PHP section', position: 0, topics: 2, posts: 3 },
                { id: 2, name: 'SQL', description: 'SQL section', position: 1, topics: 1, posts: 4 },
            ],
        });
        forumApi.adminCreateForum.mockResolvedValue({});
        forumApi.adminUpdateForum.mockResolvedValue({});
        forumApi.adminDeleteForum.mockResolvedValue(undefined);
        forumApi.adminReorderForums.mockResolvedValue(undefined);

        await TestBed.configureTestingModule({
            imports: [AdminForumList],
            providers: [{ provide: ForumApi, useValue: forumApi }, provideRouter([]), provideTaiga()],
        }).compileComponents();
    });

    it('renders forum sections without a permanent edit form', async () => {
        const fixture = TestBed.createComponent(AdminForumList);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        expect(forumApi.forums).toHaveBeenCalled();
        expect(fixture.nativeElement.textContent).toContain('PHP section');
        expect(fixture.nativeElement.querySelector('a[href="/forum/forum/1"]')).not.toBeNull();
        expect(fixture.nativeElement.querySelector('.app-list__row app-action-menu > button')?.getAttribute('aria-label')).toBe('Действия с разделом');
        expect(fixture.nativeElement.querySelector('input[name="position"]')).toBeNull();
        expect(fixture.nativeElement.querySelector('.forum-admin__handle')).not.toBeNull();

        fixture.destroy();
    });

    it('creates, edits and deletes a forum section', async () => {
        const fixture = TestBed.createComponent(AdminForumList);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            name: { set(value: string): void };
            description: { set(value: string): void };
            edit(item: { id: number; name: string; description: string | null; position: number }): void;
            save(): Promise<void>;
            remove(id: number): Promise<void>;
        };

        component.name.set(' Новый ');
        component.description.set(' Описание ');
        await component.save();

        expect(forumApi.adminCreateForum).toHaveBeenCalledWith({ name: 'Новый', description: 'Описание' });

        component.edit({ id: 1, name: 'PHP', description: 'PHP section', position: 0 });
        component.name.set(' PHP 8 ');
        await component.save();

        expect(forumApi.adminUpdateForum).toHaveBeenCalledWith(1, { name: 'PHP 8', description: 'PHP section' });

        await component.remove(1);

        expect(forumApi.adminDeleteForum).toHaveBeenCalledWith(1);

        fixture.destroy();
    });

    it('reorders forum sections through the reorder endpoint', async () => {
        const fixture = TestBed.createComponent(AdminForumList);

        fixture.detectChanges();
        await fixture.whenStable();
        await new Promise((resolve) => setTimeout(resolve));
        fixture.detectChanges();

        const component = fixture.componentInstance as unknown as {
            items: { (): Array<{ id: number; position: number }> };
            moveItem(item: { id: number }, offset: number): Promise<void>;
        };

        await component.moveItem({ id: 1 }, 1);

        expect(forumApi.adminReorderForums).toHaveBeenCalledWith([2, 1]);
        expect(component.items().map((item) => item.id)).toEqual([2, 1]);
        expect(component.items().map((item) => item.position)).toEqual([0, 1]);

        fixture.destroy();
    });
});
