<?php

namespace Bubmap\FormBuilder\Http\Resources;

use Bubmap\FormBuilder\Models\Form;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One form as the admin grid reads it.
 *
 * The schema and the settings are not repeated per row: the grid names a form
 * by what it is, and the edit page loads the document itself. The action URLs
 * are the panel's routes, named in config, so the package does not have to know
 * where the host's admin pages live.
 */
class FormResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Form $form */
        $form = $this->resource;

        return [
            'id' => $form->id,
            'name' => $form->name,
            'slug' => $form->slug,
            'description' => $form->description,
            'status' => $form->status->value,
            // Rows are layout only, so the count names the fields that collect
            // an answer rather than the boxes drawn around them.
            'fields_count' => count($form->schema->leafFields()),
            'submissions_count' => $this->whenCounted('submissions_count'),
            'opens_at' => $form->opens_at?->toDateTimeString(),
            'closes_at' => $form->closes_at?->toDateTimeString(),
            'created_at' => $form->created_at,
            'updated_at' => $form->updated_at,
            'actions' => $this->actions($form),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function actions(Form $form): array
    {
        return [
            [
                'key' => 'edit',
                'label' => __('form-builder::form-builder.actions.edit'),
                'icon' => 'EditOutlined',
                'type' => 'text',
                'action' => 'edit',
                'disabled' => false,
                'attributes' => [],
                'url' => route((string) config('form-builder.admin.routes.edit'), $form),
            ],
            [
                'key' => 'preview',
                'label' => __('form-builder::form-builder.actions.preview'),
                'icon' => 'EyeOutlined',
                'type' => 'text',
                'action' => 'preview',
                'disabled' => false,
                // The panel opens the preview in a new tab, so the list stays
                // where the admin left it.
                'attributes' => ['target' => '_blank'],
                'url' => route((string) config('form-builder.admin.routes.preview'), $form),
            ],
            [
                'key' => 'submissions',
                'label' => __('form-builder::form-builder.actions.submissions'),
                'icon' => 'UnorderedListOutlined',
                'type' => 'text',
                'action' => 'submissions',
                'disabled' => false,
                'attributes' => [],
                // The panel's list pre-filtered to this form's entries, so the
                // count in the grid is one click from the rows behind it.
                'url' => route((string) config('form-builder.admin.routes.submissions'), [
                    'filter' => ['form_id' => $form->id],
                ]),
            ],
            [
                'key' => 'delete',
                'label' => __('form-builder::form-builder.actions.delete'),
                'icon' => 'DeleteOutlined',
                'type' => 'text',
                'action' => 'delete',
                'disabled' => false,
                'attributes' => [],
                'url' => null,
            ],
        ];
    }
}
