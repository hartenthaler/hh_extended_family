<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Support;

/** Convert formatted core/Vesta output to text before escaping it for its final context. */
final class PlainText
{
    public static function fromHtml(string $html): string
    {
        // Strip real markup before decoding so encoded literal angle brackets remain text.
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Discretionary line breaks have no purpose in plain-text relationship tooltips.
        return str_replace("\u{00AD}", '', $text);
    }
}
