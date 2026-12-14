<?php

namespace App\Services;

class EntryParser
{
    public function parse(?string $raw): array
    {
        $v = trim((string) $raw);
        $v = preg_replace('/\s+/', ' ', $v);
        $split = null;
        if (preg_match('/^(.*?)(?:\s*\((SPLIT\s+[^)]+)\))$/i', $v, $m)) {
            $v = trim($m[1]);
            $split = strtoupper(trim($m[2]));
        }

        return ['entry_no' => strtoupper(trim($v)), 'split_label' => $split];
    }
}
