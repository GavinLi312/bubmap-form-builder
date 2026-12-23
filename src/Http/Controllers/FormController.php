<?php

namespace Bubmap\FormBuilder\Http\Controllers;

use Bubmap\FormBuilder\Http\Requests\StoreFormRequest;
use Bubmap\FormBuilder\Http\Requests\UpdateFormRequest;
use Bubmap\FormBuilder\Http\Resources\FormCollection;
use Bubmap\FormBuilder\Models\Form;
use Bubmap\FormBuilder\Services\FormService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;

/**
 * The admin endpoints for the forms grid.
 *
 * The listing answers JSON; the writes redirect back to the panel's index with
 * a flash, which is the contract every other admin slice of the host's follows.
 * The index route is named in config, so the package does not hard-code where
 * the host renders its pages.
 */
class FormController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected FormService $formService) {}

    public function index(): FormCollection
    {
        $this->authorize('viewAny', Form::class);

        return FormCollection::make($this->formService->search(Form::query()));
    }

    public function store(StoreFormRequest $request): RedirectResponse
    {
        $this->authorize('create', Form::class);

        $this->formService->save(null, $request->validated());

        return redirect()->route((string) config('form-builder.admin.routes.index'))
            ->with('success', __('form-builder::form-builder.messages.created'));
    }

    public function update(UpdateFormRequest $request, Form $form): RedirectResponse
    {
        $this->authorize('update', $form);

        $this->formService->save($form, $request->validated());

        return redirect()->route((string) config('form-builder.admin.routes.index'))
            ->with('success', __('form-builder::form-builder.messages.updated'));
    }

    public function destroy(Form $form): RedirectResponse
    {
        $this->authorize('delete', $form);

        $this->formService->delete($form);

        return redirect()->route((string) config('form-builder.admin.routes.index'))
            ->with('success', __('form-builder::form-builder.messages.deleted'));
    }
}
