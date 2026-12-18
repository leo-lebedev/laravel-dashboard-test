<?php

namespace App\Http\Controllers\Concerns;

trait SortsQueries
{
    /**
     * @param  array<string, string>  $allowed  field => default direction
     * @return array{0: string, 1: 'asc'|'desc'}
     */
    private function parseSort(string $sort, array $allowed, string $defaultField = 'created_at'): array
    {
        $reversed = str_starts_with($sort, '-');
        $field = $reversed ? substr($sort, 1) : $sort;

        if (! array_key_exists($field, $allowed)) {
            $fallback = $allowed[$defaultField] ?? 'desc';

            return [$defaultField, $fallback === 'desc' ? 'desc' : 'asc'];
        }

        $isDescDefault = $allowed[$field] === 'desc';

        if ($reversed) {
            /** @var 'asc'|'desc' $direction */
            $direction = $isDescDefault ? 'asc' : 'desc';
        } else {
            /** @var 'asc'|'desc' $direction */
            $direction = $isDescDefault ? 'desc' : 'asc';
        }

        return [$field, $direction];
    }
}
