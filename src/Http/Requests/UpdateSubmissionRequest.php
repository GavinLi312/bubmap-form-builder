<?php

namespace Bubmap\FormBuilder\Http\Requests;

use Bubmap\FormBuilder\Enums\SubmissionStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The payload a submission's review status is moved with.
 *
 * A submission is what a visitor answered, so only the queue status is
 * writable: the answers and the schema snapshot stay as filed.
 */
class UpdateSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::enum(SubmissionStatus::class),
            ],
        ];
    }
}
