import { AfterViewInit, Directive, ElementRef, OnDestroy, inject } from '@angular/core';

/**
 * Подсветка <pre><code> в HTML из [innerHTML]. Для одной строки кода — app-code-block.
 */
@Directive({
    selector: '[appCodeHighlight]',
})
export class CodeHighlightDirective implements AfterViewInit, OnDestroy {
    private readonly host = inject<ElementRef<HTMLElement>>(ElementRef);
    private observer?: MutationObserver;
    private highlighting = false;

    ngAfterViewInit(): void {
        void this.highlight();

        this.observer = new MutationObserver(() => {
            if (!this.highlighting) {
                void this.highlight();
            }
        });

        this.observer.observe(this.host.nativeElement, {
            childList: true,
            subtree: true,
        });
    }

    ngOnDestroy(): void {
        this.observer?.disconnect();
    }

    private static looksLikePhp(text: string): boolean {
        if (text.trimStart().startsWith('<?')) {
            return true;
        }

        if (!/\$[a-zA-Z_]\w*/.test(text)) {
            return false;
        }

        return /(?:\$_(?:GET|POST|SERVER|SESSION|COOKIE|REQUEST)|\$this\b|->|::|\?\?|\bmatch\s*\(|\bfunction\s+\w+\s*\(|\b(?:echo|print_r|var_dump|isset|unset|array)\s*\(|\bisset\s*\(|\b=>)/.test(
            text,
        );
    }

    private async highlight(): Promise<void> {
        const hasCode = this.host.nativeElement.querySelector('pre code');

        if (!hasCode) {
            return;
        }

        this.highlighting = true;

        try {
            const { default: hljs } = await import('highlight.js/lib/common');
            const blocks = this.host.nativeElement.querySelectorAll<HTMLElement>('pre code');

            for (const block of blocks) {
                if (block.dataset['highlighted'] || block.classList.contains('hljs') || !block.isConnected) {
                    continue;
                }

                for (const element of [block, block.parentElement]) {
                    if (!element) {
                        continue;
                    }

                    for (const className of Array.from(element.classList)) {
                        if (!className.startsWith('language-')) {
                            continue;
                        }

                        const language = className.slice('language-'.length);

                        if ('text' === language || !hljs.getLanguage(language)) {
                            element.classList.remove(className);
                        }
                    }
                }

                const hasLanguage = [block, block.parentElement].some(
                    (element) => element && Array.from(element.classList).some((className) => className.startsWith('language-')),
                );

                if (!hasLanguage) {
                    block.classList.add(CodeHighlightDirective.looksLikePhp(block.textContent) ? 'language-php' : 'language-plaintext');
                }

                try {
                    hljs.highlightElement(block);
                } catch {
                    // Unknown language: leave the block as plain escaped text.
                }

                const languageClass = Array.from(block.classList).find((className) => className.startsWith('language-'));
                const header = block.closest('.bb_code')?.querySelector('.bb_code_lang');

                if (languageClass && header) {
                    const language = languageClass.slice('language-'.length);
                    header.textContent = 'plaintext' === language ? 'TEXT' : language.toUpperCase();
                }
            }
        } finally {
            this.highlighting = false;
        }
    }
}
