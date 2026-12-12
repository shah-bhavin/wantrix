<?php

namespace App\Services\Ai;

use App\Models\KnowledgeDocument;

/** Dependency-free keyword retrieval over the tenant's knowledge base. Swap for embeddings later. */
class KnowledgeSearch
{
    protected const STOP = ['the', 'and', 'for', 'you', 'are', 'with', 'this', 'that', 'what', 'how', 'can', 'your', 'have', 'from', 'about', 'please'];

    public static function context(string $query, int $k = 4): string
    {
        $q = self::tokens($query);
        if (! $q) return '';
        $scored = [];
        foreach (KnowledgeDocument::all() as $doc) {
            foreach (self::chunks($doc->content) as $chunk) {
                $hits = count(array_intersect($q, self::tokens($chunk)));
                if ($hits > 0) $scored[] = ['s' => $hits, 't' => "[{$doc->title}] ".$chunk];
            }
        }
        usort($scored, fn ($a, $b) => $b['s'] <=> $a['s']);
        return implode("\n---\n", array_column(array_slice($scored, 0, $k), 't'));
    }

    protected static function tokens(string $s): array
    {
        preg_match_all('/[\p{L}\p{N}]{3,}/u', mb_strtolower($s), $m);
        return array_values(array_diff(array_unique($m[0]), self::STOP));
    }

    protected static function chunks(string $text): array
    {
        $out = []; $buf = '';
        foreach (preg_split('/\n\s*\n/', $text) as $p) {
            $buf .= ($buf ? "\n" : '').trim($p);
            if (mb_strlen($buf) > 500) { $out[] = $buf; $buf = ''; }
        }
        if (trim($buf) !== '') $out[] = $buf;
        return $out;
    }
}
