<?php

namespace Bubmap\FormBuilder\QueryBuilder\Filters;

use Illuminate\Database\Eloquent\Builder;
use Spatie\QueryBuilder\Filters\Filter;

class KeywordFilter implements Filter
{
    /**
     * {@inheritDoc}
     */
    public function __invoke(Builder $query, mixed $value, string $property): void
    {
        // The query builder splits filter values on commas, so a keyword with
        // one arrives as an array instead of a string.
        $keyword = trim(is_array($value)
            ? implode(',', array_filter($value, is_scalar(...)))
            : (string) $value);

        if ($keyword === '') {
            return;
        }

        // Escape the LIKE wildcards so a keyword of "%" is a literal search
        // instead of a match-everything oracle.
        $escaped = addcslashes($keyword, '%_\\');

        $query->where(function (Builder $query) use ($escaped): void {
            $query->where('name', 'like', '%'.$escaped.'%')
                // The slug is what the public URL is built from, so an editor
                // finds a form by the address it already knows.
                ->orWhere('slug', 'like', '%'.$escaped.'%');
        });
    }
}
