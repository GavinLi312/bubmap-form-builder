<?php

namespace Bubmap\FormBuilder\Factories;

use Bubmap\FormBuilder\Data\FormSchemaData;
use Bubmap\FormBuilder\Enums\SubmissionStatus;
use Bubmap\FormBuilder\Models\Form;
use Bubmap\FormBuilder\Models\FormSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FormSubmission>
 */
class FormSubmissionFactory extends Factory
{
    protected $model = FormSubmission::class;

    /**
     * The snapshot and the answers describe the same small form, so a test
     * that only asserts on stored shape does not have to build both by hand.
     * Callers that need the entry to match a real form pass their own
     * `schema_snapshot` and `data`.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $schema = FormSchemaData::from([
            'fields' => [
                ['key' => 'name', 'type' => 'text', 'label' => 'Name', 'required' => true],
                ['key' => 'email', 'type' => 'email', 'label' => 'Email', 'required' => true],
            ],
        ]);

        return [
            'form_id' => Form::factory(),
            'data' => [
                'name' => fake()->name(),
                'email' => fake()->safeEmail(),
            ],
            'schema_snapshot' => $schema,
            'status' => SubmissionStatus::New,
            'user_id' => null,
            'email' => fake()->safeEmail(),
            'ip' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }

    public function read(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SubmissionStatus::Read,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SubmissionStatus::Archived,
        ]);
    }

    public function spam(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SubmissionStatus::Spam,
        ]);
    }
}
