<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * MR-COR-03: sanitasi HTML konten blok artikel (allowlist) untuk mencegah Stored XSS.
 *
 * Allowlist mengikuti format yang dihasilkan editor Quill pada form artikel
 * (bold, italic, underline, list, link) ditambah beberapa tag teks umum.
 * Tag/atribut lain seperti <script>, <iframe>, atribut event handler (onerror,
 * onclick, ...), style, dan skema URL javascript: dibuang.
 */
class ArticleContentSanitizer
{
    /** Batas aman panjang input (byte); bawaan Symfony 20 KB akan memotong artikel panjang. */
    private const MAX_INPUT_LENGTH = 1_000_000;

    private static ?HtmlSanitizer $sanitizer = null;

    public static function clean(?string $html): ?string
    {
        if ($html === null || $html === '') {
            return $html;
        }

        return self::sanitizer()->sanitize($html);
    }

    private static function sanitizer(): HtmlSanitizer
    {
        return self::$sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowElement('p')
                ->allowElement('br')
                ->allowElement('strong')
                ->allowElement('b')
                ->allowElement('em')
                ->allowElement('i')
                ->allowElement('u')
                ->allowElement('s')
                ->allowElement('h2')
                ->allowElement('h3')
                ->allowElement('blockquote')
                ->allowElement('ol')
                ->allowElement('ul')
                ->allowElement('li', ['data-list'])
                ->allowElement('a', ['href', 'target'])
                ->allowLinkSchemes(['http', 'https', 'mailto'])
                ->forceAttribute('a', 'rel', 'noopener noreferrer')
                ->withMaxInputLength(self::MAX_INPUT_LENGTH)
        );
    }
}
