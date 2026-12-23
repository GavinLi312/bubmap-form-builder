<?php

namespace Bubmap\FormBuilder\QueryBuilder\Filters;

use Illuminate\Database\Eloquent\Builder;
use Spatie\QueryBuilder\Filters\Filter;

/**
 * Finds an entry by the contact details it carries or the form it answered.
 *
 * A recipient who remembers only the address that wrote, the IP that posted,
 * or the form's name still reaches the row through one box.
 */
class SubmissionKeywordFilter implements Filter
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
        // instead of a match-everything oracle. The escape character is named
        // in the clause because SQLite has no default LIKE escape character
        // the way MySQL does, and "!" avoids the backslash quoting that
        // differs between the two engines.
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);

        $query->where(function (Builder $query) use ($escaped): void {
            $like = '%'.$escaped.'%';

            $query->whereRaw("email LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("ip LIKE ? ESCAPE '!'", [$like])
                ->orWhereHas('form', function (Builder $query) use ($like): void {
                    $query->whereRaw("name LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("slug LIKE ? ESCAPE '!'", [$like]);
                });
        });
    }
}
