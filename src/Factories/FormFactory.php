<?php

namespace Bubmap\FormBuilder\Factories;

use Bubmap\FormBuilder\Data\FormSchemaData;
use Bubmap\FormBuilder\Data\FormSettingsData;
use Bubmap\FormBuilder\Data\NotificationSettingsData;
use Bubmap\FormBuilder\Enums\FormStatus;
use Bubmap\FormBuilder\Models\Form;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Form>
 */
class FormFactory extends Factory
{
    protected $model = Form::class;

    /**
     * A plain contact-style draft: schema, default settings and a name the
     * slug plugin turns into the URL.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'status' => FormStatus::Draft,
            'schema' => $this->defaultSchema(),
            'settings' => new FormSettingsData,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => FormStatus::Published,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => FormStatus::Archived,
        ]);
    }

    /**
     * Turn the submission notification on for this form.
     *
     * @param  array<int, string>  $recipients
     */
    public function notifying(array $recipients): static
    {
        return $this->state(fn (array $attributes): array => [
            'settings' => new FormSettingsData(
                notification: new NotificationSettingsData(
                    enabled: true,
                    recipients: $recipients,
                ),
            ),
        ]);
    }

    private function defaultSchema(): FormSchemaData
    {
        return FormSchemaData::from([
            'fields' => [
                ['key' => 'name', 'type' => 'text', 'label' => 'Name', 'required' => true],
                ['key' => 'email', 'type' => 'email', 'label' => 'Email', 'required' => true],
                ['key' => 'message', 'type' => 'textarea', 'label' => 'Message', 'required' => true],
            ],
        ]);
    }
}
