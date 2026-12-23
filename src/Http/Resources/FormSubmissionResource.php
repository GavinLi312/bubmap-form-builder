<?php

namespace Bubmap\FormBuilder\Http\Resources;

use Bubmap\FormBuilder\Models\FormSubmission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One submission as the admin grid reads it.
 *
 * The answers themselves are not repeated per row: the grid names who wrote,
 * which form they answered and where the entry sits in the queue, and the
 * entry page loads the answers themselves.
 */
class FormSubmissionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var FormSubmission $submission */
        $submission = $this->resource;

        return [
            'id' => $submission->id,
            'form_id' => $submission->form_id,
            'form_name' => $submission->form->name,
            'form_slug' => $submission->form->slug,
            'status' => $submission->status->value,
            'email' => $submission->email,
            'created_at' => $submission->created_at,
            'updated_at' => $submission->updated_at,
            'actions' => $this->actions($submission),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function actions(FormSubmission $submission): array
    {
        return [
            [
                'key' => 'view',
                'label' => __('form-builder::form-builder.actions.view'),
                'icon' => 'EyeOutlined',
                'type' => 'text',
                'action' => 'view',
                'disabled' => false,
                'attributes' => [],
                'url' => route((string) config('form-builder.admin.routes.submission'), $submission),
            ],
        ];
    }
}
