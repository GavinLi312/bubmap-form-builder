<?php

namespace Bubmap\FormBuilder\Services;

use Bubmap\FormBuilder\Concerns\ResolvesPerPage;
use Bubmap\FormBuilder\Enums\SubmissionStatus;
use Bubmap\FormBuilder\Models\FormSubmission;
use Bubmap\FormBuilder\QueryBuilder\Filters\SubmissionKeywordFilter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * The admin grid of entries forms have received and the one write over them.
 *
 * The answers are written by a visitor, so the panel never edits them; an
 * editor only moves an entry along the review queue. Each row names the form
 * it belongs to, which is what lets the grid filter by form and search across
 * it.
 */
class FormSubmissionService
{
    use ResolvesPerPage;

    public function search(Builder $query): LengthAwarePaginator
    {
        return QueryBuilder::for($query->with('form:id,name,slug'))
            ->allowedFilters([
                AllowedFilter::custom('keyword', new SubmissionKeywordFilter),
                AllowedFilter::exact('form_id'),
                AllowedFilter::exact('status'),
            ])
            ->allowedSorts(['id', 'status', 'created_at'])
            ->defaultSort('-id')
            ->paginate($this->resolvePerPage());
    }

    /**
     * Move one entry along the review queue.
     *
     * Only the status is written: the answers, the schema snapshot and the
     * visitor details stay as the entry was filed.
     */
    public function updateStatus(FormSubmission $submission, SubmissionStatus $status): void
    {
        $submission->update(['status' => $status]);
    }
}
