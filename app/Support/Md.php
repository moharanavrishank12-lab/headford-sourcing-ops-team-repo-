<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use League\CommonMark\CommonMarkConverter;

/** Safe formatted text: raw HTML is shown as text and javascript: links are removed. */
class Md
{
    public static function html(?string $text): HtmlString
    {
        $c = new CommonMarkConverter(['html_input' => 'escape', 'allow_unsafe_links' => false, 'max_nesting_level' => 20]);

        return new HtmlString((string) $c->convert((string) $text));
    }
}
