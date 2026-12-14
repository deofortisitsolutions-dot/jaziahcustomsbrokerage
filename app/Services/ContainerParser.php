<?php

namespace App\Services;

class ContainerParser
{
    public function parse(?string $raw): array
    {
        if (! $raw) {
            return [];
        } $raw = strtoupper($raw);
        preg_match_all('/\b[A-Z]{4}\s*\d{7}\b/', $raw, $m);
        $items = array_map(fn ($x) => preg_replace('/\s+/', '', $x), $m[0] ?? []);
        if (! $items) {
            foreach (preg_split('/[\n,;]+/', $raw) as $line) {
                $v = preg_replace('/^\s*\d+[\.\)\-]\s*/', '', trim($line));
                $v = preg_replace('/\s+/', '', $v);
                if (strlen($v) >= 8) {
                    $items[] = $v;
                }
            }
        }

        return array_values(array_unique(array_filter($items)));
    }
}
