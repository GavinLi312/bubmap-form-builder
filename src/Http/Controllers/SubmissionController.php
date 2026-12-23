<?php

namespace Bubmap\FormBuilder\Http\Controllers;

use Bubmap\FormBuilder\Enums\SubmissionStatus;
use Bubmap\FormBuilder\Http\Requests\UpdateSubmissionRequest;
use Bubmap\FormBuilder\Http\Resources\FormSubmissionCollection;
use Bubmap\FormBuilder\Models\FormSubmission;
use Bubmap\FormBuilder\Services\FormSubmissionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;

/**
 * The admin endpoints for the submissions grid and the entry page.
 *
 * The listing answers JSON; the host renders the page. The one write moves an
 * entry along its review queue and redirects back to the entry page. The route
 * names are config alongside the form routes, so the package does not hard-code
 * where the host mounts its admin API or renders its pages.
 */
class SubmissionController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected FormSubmissionService $submissionService) {}

    public function index(): FormSubmissionCollection
    {
        $this->authorize('viewAny', FormSubmission::class);

        return FormSubmissionCollection::make($this->submissionService->search(FormSubmission::query()));
    }

    public function update(UpdateSubmissionRequest $request, FormSubmission $formSubmission): RedirectResponse
    {
        $this->authorize('update', $formSubmission);

        $this->submissionService->updateStatus(
            $formSubmission,
            SubmissionStatus::from((string) $request->validated('status')),
        );

        return redirect()->route((string) config('form-builder.admin.routes.submission'), $formSubmission)
            ->with('success', __('form-builder::form-builder.messages.submission_updated'));
    }
}
