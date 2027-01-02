import { WritableSignal, signal } from '@angular/core';

export interface FilterField<T> {
    readonly value: WritableSignal<T>;
    readonly draft: WritableSignal<T>;
    set(value: T): void;
    sync(): void;
    commit(): void;
    reset(): void;
}

export interface FilterGroup {
    sync(): void;
    commit(): void;
    reset(): void;
}

interface DraftableField {
    sync(): void;
    commit(): void;
    reset(): void;
}

export function createFilterField<T>(initial: T): FilterField<T> {
    const value = signal(initial);
    const draft = signal(initial);

    return {
        value,
        draft,
        set(next: T): void {
            value.set(next);
            draft.set(next);
        },
        sync(): void {
            draft.set(value());
        },
        commit(): void {
            value.set(draft());
        },
        reset(): void {
            value.set(initial);
            draft.set(initial);
        },
    };
}

export function createFilterGroup(fields: readonly DraftableField[]): FilterGroup {
    return {
        sync(): void {
            for (const field of fields) {
                field.sync();
            }
        },
        commit(): void {
            for (const field of fields) {
                field.commit();
            }
        },
        reset(): void {
            for (const field of fields) {
                field.reset();
            }
        },
    };
}
