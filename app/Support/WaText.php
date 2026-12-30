<?php

namespace App\Support;

/** Shows a message the way WhatsApp does: links are clickable, *bold*, _italic_, ~strike~ and ```code``` work. Always safe against HTML injection. */
final class WaText
{
    public static function format(?string $text): string
    {
        $html = htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');

        // 1) links first, hidden behind a placeholder so the _ and * inside a link are never treated as formatting
        $links = [];
        $html = preg_replace_callback('~https?://[^\s<]+~i', function ($m) use (&$links) {
            $url = rtrim($m[0], '.,;:!?)');
            $tail = substr($m[0], strlen($url));
            $links[] = '<a href="'.$url.'" target="_blank" rel="noopener noreferrer" class="break-all text-[#027eb5] underline">'.$url.'</a>'.$tail;
            return "\x00L".(count($links) - 1)."\x00";
        }, $html);

        // 2) WhatsApp formatting
        $html = preg_replace('/```(.+?)```/s', '<code class="rounded bg-black/5 px-1 font-mono text-[13px]">$1</code>', $html);
        $html = preg_replace('/(?<![\w*])\*(?!\s)([^*\n]+?)(?<!\s)\*(?![\w*])/u', '<strong>$1</strong>', $html);
        $html = preg_replace('/(?<![\w_])_(?!\s)([^_\n]+?)(?<!\s)_(?![\w_])/u', '<em>$1</em>', $html);
        $html = preg_replace('/(?<![\w~])~(?!\s)([^~\n]+?)(?<!\s)~(?![\w~])/u', '<s>$1</s>', $html);

        // 3) links back
        foreach ($links as $i => $link) {
            $html = str_replace("\x00L{$i}\x00", $link, $html);
        }
        return $html;
    }
}
