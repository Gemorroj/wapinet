import { A11yModule } from '@angular/cdk/a11y';
import { Component, HostListener, computed, input, output } from '@angular/core';
import { TuiButton, TuiHintDirective, TuiIcon } from '@taiga-ui/core';

export interface ImageLightboxItem {
    readonly src: string;
    readonly alt: string;
    readonly downloadUrl: string;
    readonly downloadName: string;
}

@Component({
    imports: [A11yModule, TuiButton, TuiHintDirective, TuiIcon],
    selector: 'app-image-lightbox',
    styleUrl: './image-lightbox.css',
    templateUrl: './image-lightbox.html',
})
export class ImageLightbox {
    readonly images = input.required<readonly ImageLightboxItem[]>();
    readonly index = input.required<number>();
    readonly closed = output<void>();
    readonly indexChange = output<number>();

    protected readonly current = computed(() => this.images()[this.index()] ?? null);
    protected readonly hasPrevious = computed(() => this.index() > 0);
    protected readonly hasNext = computed(() => this.index() < this.images().length - 1);

    @HostListener('document:keydown', ['$event'])
    protected onKeydown(event: KeyboardEvent): void {
        if (event.key === 'Escape') {
            event.preventDefault();
            this.closed.emit();
        } else if (event.key === 'ArrowLeft' && this.hasPrevious()) {
            event.preventDefault();
            this.indexChange.emit(this.index() - 1);
        } else if (event.key === 'ArrowRight' && this.hasNext()) {
            event.preventDefault();
            this.indexChange.emit(this.index() + 1);
        }
    }

    protected close(): void {
        this.closed.emit();
    }

    protected onBackdrop(event: MouseEvent): void {
        if (event.target === event.currentTarget) {
            this.close();
        }
    }
}
