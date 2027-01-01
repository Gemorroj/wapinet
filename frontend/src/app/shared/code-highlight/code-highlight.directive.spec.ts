import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';

import { CodeHighlightDirective } from './code-highlight.directive';

@Component({
    imports: [CodeHighlightDirective],
    template: `<div appCodeHighlight [innerHTML]="html"></div>`,
})
class Host {
    html =
        '<div class="bb_code"><div class="bb_code_header"><span class="bb_code_lang">TEXT</span></div><pre><code class="language-text">&lt;?php echo 1;</code></pre></div>';
}

describe('CodeHighlightDirective', () => {
    beforeEach(async () => {
        await TestBed.configureTestingModule({
            imports: [Host],
        }).compileComponents();
    });

    it('auto-detects legacy code blocks without an explicit language', async () => {
        const fixture = TestBed.createComponent(Host);

        fixture.detectChanges();
        await new Promise((resolve) => setTimeout(resolve, 100));
        fixture.detectChanges();

        const code = fixture.nativeElement.querySelector('code') as HTMLElement;
        const header = fixture.nativeElement.querySelector('.bb_code_lang') as HTMLElement;

        expect(code.classList.contains('language-text')).toBe(false);
        expect(code.classList.contains('language-php')).toBe(true);
        expect(code.classList.contains('hljs')).toBe(true);
        expect(code.querySelector('span')).not.toBeNull();
        expect(header.textContent).toBe('PHP');

        fixture.destroy();
    });

    it('forces PHP for legacy PHP code blocks with the opening tag', async () => {
        const fixture = TestBed.createComponent(Host);

        fixture.componentInstance.html =
            '<div class="bb_code"><div class="bb_code_header"><span class="bb_code_lang">TEXT</span></div><pre><code class="language-text">&lt;?php function filtro($a) { $a = mysql_escape_string($a); }</code></pre></div>';
        fixture.detectChanges();
        await new Promise((resolve) => setTimeout(resolve, 100));
        fixture.detectChanges();

        const code = fixture.nativeElement.querySelector('code') as HTMLElement;

        expect(code.classList.contains('language-php')).toBe(true);
        expect(code.classList.contains('hljs')).toBe(true);

        fixture.destroy();
    });

    it('forces PHP for PHP-looking legacy code without an opening tag', async () => {
        const fixture = TestBed.createComponent(Host);

        fixture.componentInstance.html =
            '<div class="bb_code"><div class="bb_code_header"><span class="bb_code_lang">TEXT</span></div><pre><code class="language-text">$title = $title_str ?? match($sort) {\n    \'top\' => \'Топ\',\n    \'default\' => \'DFM\'\n};</code></pre></div>';
        fixture.detectChanges();
        await new Promise((resolve) => setTimeout(resolve, 100));
        fixture.detectChanges();

        const code = fixture.nativeElement.querySelector('code') as HTMLElement;
        const header = fixture.nativeElement.querySelector('.bb_code_lang') as HTMLElement;

        expect(code.classList.contains('language-php')).toBe(true);
        expect(code.classList.contains('language-ruby')).toBe(false);
        expect(header.textContent).toBe('PHP');

        fixture.destroy();
    });

    it('keeps legacy plain-text blocks plain instead of guessing a language', async () => {
        const fixture = TestBed.createComponent(Host);

        fixture.componentInstance.html =
            '<div class="bb_code"><div class="bb_code_header"><span class="bb_code_lang">TEXT</span></div><pre><code class="language-text">#EXTM3U\n#EXTINF:280,Artist - Track\nhttps://example.com/track.mp3</code></pre></div>';
        fixture.detectChanges();
        await new Promise((resolve) => setTimeout(resolve, 100));
        fixture.detectChanges();

        const code = fixture.nativeElement.querySelector('code') as HTMLElement;
        const header = fixture.nativeElement.querySelector('.bb_code_lang') as HTMLElement;

        expect(code.classList.contains('language-plaintext')).toBe(true);
        expect(code.classList.contains('language-less')).toBe(false);
        expect(header.textContent).toBe('TEXT');

        fixture.destroy();
    });

    it('keeps highlighting code blocks with a known language', async () => {
        const fixture = TestBed.createComponent(Host);

        fixture.componentInstance.html = '<div class="bb_code"><pre><code class="language-php">echo 1;</code></pre></div>';
        fixture.detectChanges();
        await new Promise((resolve) => setTimeout(resolve, 100));
        fixture.detectChanges();

        const code = fixture.nativeElement.querySelector('code') as HTMLElement;

        expect(code.classList.contains('language-php')).toBe(true);
        expect(code.classList.contains('hljs')).toBe(true);

        fixture.destroy();
    });
});
