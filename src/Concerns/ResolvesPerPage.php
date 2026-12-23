<?php

namespace Bubmap\FormBuilder\Concerns;

/**
 * Resolves the page size asked for by the admin grid, falling back to the
 * package's configured default and clamping it so a request cannot pull the
 * whole table in one response (or send a non-numeric/negative size).
 */
trait ResolvesPerPage
{
    protected function resolvePerPage(): int
    {
        $requested = request()->input('per_page');

        $perPage = is_scalar($requested) ? (int) $requested : 0;

        if ($perPage < 1) {
            $perPage = (int) config('form-builder.per_page.default');
        }

        return max(1, min($perPage, (int) config('form-builder.per_page.max')));
    }
}
