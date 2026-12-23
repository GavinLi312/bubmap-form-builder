<?php

namespace Bubmap\FormBuilder\Tests\Feature\Admin;

use Bubmap\FormBuilder\Data\FormSettingsData;
use Bubmap\FormBuilder\Enums\FieldType;
use Bubmap\FormBuilder\Enums\FormStatus;
use Bubmap\FormBuilder\Models\Form;
use Bubmap\FormBuilder\Models\FormSubmission;
use Bubmap\FormBuilder\Tests\TestCase;
use Workbench\App\Models\User;

/**
 * The admin endpoints the package serves over the forms it owns.
 *
 * The host owns the panel pages these endpoints redirect to; the suite mounts
 * stubs for them in the workbench so the contract the endpoints answer with is
 * exercised as a host would use it.
 */
class FormManagementTest extends TestCase
{
    /**
     * @param  array<int, string>  $permissions
     */
    private function admin(array $permissions = []): User
    {
        return User::factory()->withPermissions(...($permissions ?: [
            'view-any-form',
            'view-form',
            'create-form',
            'update-form',
            'delete-form',
        ]))->create();
    }

    /**
     * A complete payload as the field editor posts it.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        $base = [
            'name' => 'Contact Us',
            'description' => 'Reach the team',
            'status' => 'draft',
            'opens_at' => null,
            'closes_at' => null,
            'schema' => [
                'version' => 1,
                'fields' => [
                    [
                        'key' => 'name',
                        'type' => 'text',
                        'label' => 'Your name',
                        'required' => true,
                        'placeholder' => 'Jane',
                        'help' => null,
                        'options' => [],
                        'min' => 2,
                        'max' => 100,
                    ],
                    [
                        'key' => 'email',
                        'type' => 'email',
                        'label' => 'Email',
                        'required' => true,
                    ],
                    [
                        'key' => 'topic',
                        'type' => 'select',
                        'label' => 'Topic',
                        'required' => false,
                        'options' => [
                            ['value' => 'general', 'label' => 'General'],
                            ['value' => 'billing', 'label' => 'Billing'],
                        ],
                    ],
                ],
            ],
            'settings' => [
                'require_login' => false,
                'submit_label' => 'Send',
                'success_message' => 'Thank you!',
                'notification' => [
                    'enabled' => true,
                    'recipients' => ['ops@example.com'],
                ],
            ],
        ];

        return array_replace($base, $overrides);
    }

    public function test_admin_can_list_forms_with_counts_and_actions(): void
    {
        $form = Form::factory()->create();
        FormSubmission::factory()->count(2)->for($form)->create();

        $this->actingAs($this->admin())
            ->getJson(route('admin.api.forms.index', ['per_page' => 50]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure([
                'data' => [
                    [
                        'id',
                        'name',
                        'slug',
                        'description',
                        'status',
                        'fields_count',
                        'submissions_count',
                        'opens_at',
                        'closes_at',
                        'created_at',
                        'updated_at',
                        'actions',
                    ],
                ],
                'meta',
            ])
            ->assertJsonPath('data.0.id', $form->id)
            ->assertJsonPath('data.0.fields_count', 3)
            ->assertJsonPath('data.0.submissions_count', 2)
            ->assertJsonPath('data.0.actions.0.key', 'edit')
            ->assertJsonPath('data.0.actions.0.url', route('admin.forms.edit', $form))
            ->assertJsonPath('data.0.actions.0.label', __('form-builder::form-builder.actions.edit'))
            ->assertJsonPath('data.0.actions.1.key', 'preview')
            ->assertJsonPath('data.0.actions.1.url', route('admin.forms.preview', $form))
            ->assertJsonPath('data.0.actions.1.label', __('form-builder::form-builder.actions.preview'))
            ->assertJsonPath('data.0.actions.1.attributes.target', '_blank')
            ->assertJsonPath('data.0.actions.2.key', 'submissions')
            ->assertJsonPath('data.0.actions.2.url', route('admin.form-submissions.index', [
                'filter' => ['form_id' => $form->id],
            ]))
            ->assertJsonPath('data.0.actions.2.label', __('form-builder::form-builder.actions.submissions'))
            ->assertJsonPath('data.0.actions.3.key', 'delete');
    }

    public function test_forms_are_listed_newest_first_by_default(): void
    {
        $older = Form::factory()->create();
        $newer = Form::factory()->create();

        $this->actingAs($this->admin())
            ->getJson(route('admin.api.forms.index', ['per_page' => 50]))
            ->assertOk()
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id);
    }

    public function test_admin_can_filter_forms_by_keyword_across_name_and_slug(): void
    {
        Form::factory()->create(['name' => 'Contact Us']);
        Form::factory()->create(['name' => 'Volunteer Signup']);

        $this->actingAs($this->admin())
            ->getJson(route('admin.api.forms.index', [
                'filter' => ['keyword' => 'contact'],
                'per_page' => 50,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'contact-us');

        $this->actingAs($this->admin())
            ->getJson(route('admin.api.forms.index', [
                'filter' => ['keyword' => 'volunteer-signup'],
                'per_page' => 50,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Volunteer Signup');
    }

    public function test_keyword_with_a_comma_is_matched_as_text(): void
    {
        Form::factory()->create(['name' => 'Feedback,Urgent Desk']);

        // The query builder splits filter values on commas, so the keyword
        // arrives as an array and must not reach the scope as one.
        $this->actingAs($this->admin())
            ->getJson(route('admin.api.forms.index', [
                'filter' => ['keyword' => 'Feedback,Urgent'],
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Feedback,Urgent Desk');
    }

    public function test_admin_can_filter_forms_by_status(): void
    {
        Form::factory()->published()->create();
        Form::factory()->archived()->create();
        Form::factory()->create();

        $this->actingAs($this->admin())
            ->getJson(route('admin.api.forms.index', [
                'filter' => ['status' => 'published'],
                'per_page' => 50,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'published');

        $this->actingAs($this->admin())
            ->getJson(route('admin.api.forms.index', [
                'filter' => ['status' => 'published,draft'],
                'per_page' => 50,
            ]))
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_keyword_and_status_filters_are_combined(): void
    {
        Form::factory()->published()->create(['name' => 'Contact Us']);
        Form::factory()->create(['name' => 'Contact Support']);
        Form::factory()->published()->create(['name' => 'Volunteer Signup']);

        $this->actingAs($this->admin())
            ->getJson(route('admin.api.forms.index', [
                'filter' => ['keyword' => 'Contact', 'status' => 'published'],
                'per_page' => 50,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Contact Us');
    }

    public function test_the_page_size_is_clamped_to_the_configured_bounds(): void
    {
        Form::factory()->create();

        $this->actingAs($this->admin())
            ->getJson(route('admin.api.forms.index', ['per_page' => 500]))
            ->assertOk()
            ->assertJsonPath('meta.per_page', (int) config('form-builder.per_page.max'));

        $this->actingAs($this->admin())
            ->getJson(route('admin.api.forms.index'))
            ->assertOk()
            ->assertJsonPath('meta.per_page', (int) config('form-builder.per_page.default'));
    }

    public function test_admin_can_create_a_form(): void
    {
        $user = $this->admin();

        $this->actingAs($user)
            ->post(route('admin.api.forms.store'), $this->payload([
                'opens_at' => '2026-12-22 09:00:00',
                'closes_at' => '2026-12-23 09:00:00',
            ]))
            ->assertRedirect(route('admin.forms.index'))
            ->assertSessionHas('success', __('form-builder::form-builder.messages.created'));

        $form = Form::query()->sole();

        $this->assertSame('Contact Us', $form->name);
        $this->assertSame('contact-us', $form->slug);
        $this->assertSame(FormStatus::Draft, $form->status);
        $this->assertSame(['name', 'email', 'topic'], $form->schema->fieldKeys());

        $nameField = $form->schema->field('name');
        $topicField = $form->schema->field('topic');

        $this->assertNotNull($nameField);
        $this->assertNotNull($topicField);
        $this->assertSame('Your name', $nameField->label);
        $this->assertSame(2, $nameField->min);
        $this->assertSame(100, $nameField->max);
        $this->assertCount(2, $topicField->options);
        $this->assertSame('general', $topicField->options[0]->value);
        $this->assertSame('Send', $form->settings->submit_label);
        $this->assertTrue($form->settings->notification->enabled);
        $this->assertSame(['ops@example.com'], $form->settings->notification->recipients);
        $this->assertSame('2026-12-22 09:00:00', $form->opens_at?->toDateTimeString());
        $this->assertSame('2026-12-23 09:00:00', $form->closes_at?->toDateTimeString());
        $this->assertSame($user->id, $form->created_by);
        $this->assertSame($user->id, $form->updated_by);
    }

    public function test_the_slug_is_generated_from_the_name_and_cannot_be_overridden(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'name' => 'Contact Us',
                'slug' => 'manual-slug',
            ]))
            ->assertRedirect(route('admin.forms.index'));

        $this->assertDatabaseHas('forms', [
            'name' => 'Contact Us',
            'slug' => 'contact-us',
        ]);
        $this->assertDatabaseMissing('forms', ['slug' => 'manual-slug']);
    }

    public function test_the_slug_is_deduplicated_when_the_name_is_taken(): void
    {
        Form::factory()->create(['name' => 'Contact Us']);

        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload(['name' => 'Contact Us']))
            ->assertRedirect(route('admin.forms.index'));

        $this->assertDatabaseHas('forms', ['slug' => 'contact-us-1']);
    }

    public function test_required_fields_are_validated(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), [])
            ->assertSessionHasErrors([
                'name',
                'status',
                'schema',
                'settings',
                'settings.submit_label',
                'settings.notification',
            ]);

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_invalid_status_and_field_shape_are_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'status' => 'live',
                'schema' => [
                    'version' => 1,
                    'fields' => [
                        ['key' => 'Bad Key', 'type' => 'signature', 'label' => 'Signature'],
                    ],
                ],
            ]))
            ->assertSessionHasErrors([
                'status',
                'schema.fields.0.key',
                'schema.fields.0.type',
            ]);

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_duplicate_field_keys_are_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'schema' => [
                    'version' => 1,
                    'fields' => [
                        ['key' => 'name', 'type' => 'text', 'label' => 'One'],
                        ['key' => 'name', 'type' => 'text', 'label' => 'Two'],
                    ],
                ],
            ]))
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_a_schema_cannot_exceed_the_configured_field_cap(): void
    {
        $max = (int) config('form-builder.schema.max_fields');

        $fields = [];

        for ($index = 0; $index <= $max; $index++) {
            $fields[] = ['key' => 'field_'.$index, 'type' => 'text', 'label' => 'Field '.$index];
        }

        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'schema' => ['version' => 1, 'fields' => $fields],
            ]))
            ->assertSessionHasErrors('schema.fields');

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_a_choice_field_needs_options(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'schema' => [
                    'version' => 1,
                    'fields' => [
                        ['key' => 'topic', 'type' => 'radio', 'label' => 'Topic'],
                    ],
                ],
            ]))
            ->assertSessionHasErrors('schema.fields.0.options');

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_a_choice_field_cannot_list_one_option_value_twice(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'schema' => [
                    'version' => 1,
                    'fields' => [
                        [
                            'key' => 'topic',
                            'type' => 'checkboxes',
                            'label' => 'Topic',
                            'options' => [
                                ['value' => 'general', 'label' => 'General'],
                                ['value' => 'general', 'label' => 'Other'],
                            ],
                        ],
                    ],
                ],
            ]))
            ->assertSessionHasErrors('schema.fields.0.options');

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_the_minimum_cannot_exceed_the_maximum(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'schema' => [
                    'version' => 1,
                    'fields' => [
                        ['key' => 'age', 'type' => 'number', 'label' => 'Age', 'min' => 18, 'max' => 10],
                    ],
                ],
            ]))
            ->assertSessionHasErrors('schema.fields.0.max');

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_a_form_cannot_be_published_without_fields(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'status' => 'published',
                'schema' => ['version' => 1, 'fields' => []],
            ]))
            ->assertSessionHasErrors('schema.fields');

        $this->assertDatabaseCount('forms', 0);

        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload(['status' => 'published']))
            ->assertRedirect(route('admin.forms.index'));

        $this->assertDatabaseHas('forms', [
            'name' => 'Contact Us',
            'status' => 'published',
        ]);
    }

    public function test_a_form_cannot_close_before_it_opens(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'opens_at' => '2026-12-23 09:00:00',
                'closes_at' => '2026-12-22 09:00:00',
            ]))
            ->assertSessionHasErrors('closes_at');

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_notification_recipients_must_be_email_addresses(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'settings' => [
                    'require_login' => false,
                    'submit_label' => 'Send',
                    'success_message' => null,
                    'notification' => [
                        'enabled' => true,
                        'recipients' => ['not-an-email'],
                    ],
                ],
            ]))
            ->assertSessionHasErrors('settings.notification.recipients.0');

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_notification_recipients_are_capped(): void
    {
        $max = (int) config('form-builder.notifications.max_recipients');

        $recipients = [];

        for ($index = 0; $index <= $max; $index++) {
            $recipients[] = 'ops'.$index.'@example.com';
        }

        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'settings' => [
                    'require_login' => false,
                    'submit_label' => 'Send',
                    'success_message' => null,
                    'notification' => [
                        'enabled' => true,
                        'recipients' => $recipients,
                    ],
                ],
            ]))
            ->assertSessionHasErrors('settings.notification.recipients');

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_turnstile_is_saved_as_a_form_setting(): void
    {
        config()->set('services.turnstile.key', 'site-key');
        config()->set('services.turnstile.secret', 'secret-key');

        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'settings' => [
                    'require_login' => false,
                    'turnstile' => true,
                    'submit_label' => 'Send',
                    'success_message' => null,
                    'notification' => [
                        'enabled' => false,
                        'recipients' => [],
                    ],
                ],
            ]))
            ->assertRedirect(route('admin.forms.index'));

        $form = Form::query()->sole();

        $this->assertTrue($form->settings->turnstile);
    }

    public function test_turnstile_cannot_be_enabled_without_configured_keys(): void
    {
        config()->set('services.turnstile.key', '');
        config()->set('services.turnstile.secret', '');

        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'settings' => [
                    'require_login' => false,
                    'turnstile' => true,
                    'submit_label' => 'Send',
                    'success_message' => null,
                    'notification' => [
                        'enabled' => false,
                        'recipients' => [],
                    ],
                ],
            ]))
            ->assertSessionHasErrors([
                'settings.turnstile' => __('form-builder::form-builder.messages.turnstile_not_configured'),
            ]);

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_turnstile_can_be_turned_off_again(): void
    {
        config()->set('services.turnstile.key', '');
        config()->set('services.turnstile.secret', '');

        $form = Form::factory()->create([
            'settings' => new FormSettingsData(turnstile: true),
        ]);

        $this->actingAs($this->admin())
            ->patch(route('admin.api.forms.update', $form), $this->payload([
                'settings' => [
                    'require_login' => false,
                    'turnstile' => false,
                    'submit_label' => 'Send',
                    'success_message' => null,
                    'notification' => [
                        'enabled' => false,
                        'recipients' => [],
                    ],
                ],
            ]))
            ->assertRedirect(route('admin.forms.index'));

        $this->assertFalse($form->refresh()->settings->turnstile);
    }

    public function test_turnstile_setting_must_be_a_boolean(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'settings' => [
                    'require_login' => false,
                    'turnstile' => 'sometimes',
                    'submit_label' => 'Send',
                    'success_message' => null,
                    'notification' => [
                        'enabled' => false,
                        'recipients' => [],
                    ],
                ],
            ]))
            ->assertSessionHasErrors('settings.turnstile');

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_admin_can_update_a_form(): void
    {
        $form = Form::factory()->create([
            'name' => 'Old Name',
            'slug' => 'old-name',
            'status' => FormStatus::Draft,
        ]);
        $user = $this->admin();

        $this->actingAs($user)
            ->patch(route('admin.api.forms.update', $form), $this->payload([
                'name' => 'Contact Us',
                'status' => 'published',
            ]))
            ->assertRedirect(route('admin.forms.index'))
            ->assertSessionHas('success', __('form-builder::form-builder.messages.updated'));

        $form->refresh();

        $this->assertSame('Contact Us', $form->name);
        $this->assertSame('contact-us', $form->slug);
        $this->assertSame(FormStatus::Published, $form->status);
        $this->assertSame(['name', 'email', 'topic'], $form->schema->fieldKeys());
        $this->assertSame('Send', $form->settings->submit_label);
        $this->assertSame($user->id, $form->updated_by);
    }

    public function test_duplicate_notification_recipients_are_stored_once(): void
    {
        $form = Form::factory()->create();

        $this->actingAs($this->admin())
            ->patch(route('admin.api.forms.update', $form), $this->payload([
                'settings' => [
                    'require_login' => true,
                    'submit_label' => 'Send',
                    'success_message' => null,
                    'notification' => [
                        'enabled' => true,
                        'recipients' => ['ops@example.com', 'ops@example.com', 'desk@example.com'],
                    ],
                ],
            ]))
            ->assertRedirect(route('admin.forms.index'));

        $form->refresh();

        $this->assertTrue($form->settings->require_login);
        $this->assertSame(['ops@example.com', 'desk@example.com'], $form->settings->notification->recipients);
    }

    public function test_admin_can_delete_a_form_and_its_submissions_go_with_it(): void
    {
        $form = Form::factory()->create();
        $submission = FormSubmission::factory()->for($form)->create();

        $this->actingAs($this->admin())
            ->delete(route('admin.api.forms.destroy', $form))
            ->assertRedirect(route('admin.forms.index'))
            ->assertSessionHas('success', __('form-builder::form-builder.messages.deleted'));

        $this->assertDatabaseMissing('forms', ['id' => $form->id]);
        $this->assertDatabaseMissing('form_submissions', ['id' => $submission->id]);
    }

    public function test_admin_can_create_a_form_with_a_two_column_row(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'schema' => [
                    'version' => 1,
                    'fields' => [
                        [
                            'key' => 'row_1',
                            'type' => 'row',
                            'label' => 'Row',
                            'fields' => [
                                ['key' => 'first_name', 'type' => 'text', 'label' => 'First name', 'required' => true],
                                ['key' => 'last_name', 'type' => 'text', 'label' => 'Last name'],
                            ],
                        ],
                    ],
                ],
            ]))
            ->assertRedirect(route('admin.forms.index'))
            ->assertSessionHas('success', __('form-builder::form-builder.messages.created'));

        $form = Form::query()->sole();

        $this->assertSame(['first_name', 'last_name'], $form->schema->fieldKeys());
        $this->assertSame(FieldType::Row, $form->schema->fields[0]->type);
        $this->assertCount(2, $form->schema->fields[0]->fields);

        $firstName = $form->schema->field('first_name');

        $this->assertNotNull($firstName);
        $this->assertTrue($firstName->required);
    }

    public function test_the_list_counts_the_fields_laid_out_in_a_row(): void
    {
        Form::factory()->create([
            'schema' => [
                'fields' => [
                    [
                        'key' => 'row_1',
                        'type' => 'row',
                        'label' => 'Row',
                        'fields' => [
                            ['key' => 'first_name', 'type' => 'text', 'label' => 'First name'],
                            ['key' => 'last_name', 'type' => 'text', 'label' => 'Last name'],
                        ],
                    ],
                ],
            ],
        ]);

        $this->actingAs($this->admin())
            ->getJson(route('admin.api.forms.index'))
            ->assertOk()
            ->assertJsonPath('data.0.fields_count', 2);
    }

    public function test_a_row_needs_at_least_one_field_inside_it(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'schema' => [
                    'version' => 1,
                    'fields' => [
                        ['key' => 'row_1', 'type' => 'row', 'label' => 'Row', 'fields' => []],
                    ],
                ],
            ]))
            ->assertSessionHasErrors([
                'schema.fields.0.fields' => __('form-builder::form-builder.messages.row_requires_fields'),
            ]);

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_a_row_cannot_hold_more_fields_than_the_configured_columns(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'schema' => [
                    'version' => 1,
                    'fields' => [
                        [
                            'key' => 'row_1',
                            'type' => 'row',
                            'label' => 'Row',
                            'fields' => [
                                ['key' => 'one', 'type' => 'text', 'label' => 'One'],
                                ['key' => 'two', 'type' => 'text', 'label' => 'Two'],
                                ['key' => 'three', 'type' => 'text', 'label' => 'Three'],
                            ],
                        ],
                    ],
                ],
            ]))
            ->assertSessionHasErrors([
                'schema.fields.0.fields' => __('form-builder::form-builder.messages.row_too_many_fields', [
                    'max' => (int) config('form-builder.schema.row_columns'),
                ]),
            ]);

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_a_row_cannot_be_placed_inside_another_row(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'schema' => [
                    'version' => 1,
                    'fields' => [
                        [
                            'key' => 'row_1',
                            'type' => 'row',
                            'label' => 'Row',
                            'fields' => [
                                [
                                    'key' => 'row_2',
                                    'type' => 'row',
                                    'label' => 'Inner',
                                    'fields' => [
                                        ['key' => 'name', 'type' => 'text', 'label' => 'Name'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ]))
            ->assertSessionHasErrors('schema.fields.0.fields.0.type');

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_only_a_row_may_hold_other_fields(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'schema' => [
                    'version' => 1,
                    'fields' => [
                        [
                            'key' => 'name',
                            'type' => 'text',
                            'label' => 'Name',
                            'fields' => [
                                ['key' => 'first_name', 'type' => 'text', 'label' => 'First name'],
                            ],
                        ],
                    ],
                ],
            ]))
            ->assertSessionHasErrors([
                'schema.fields.0.fields' => __('form-builder::form-builder.messages.fields_only_on_row'),
            ]);

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_keys_have_to_be_unique_across_rows_and_the_top_level(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'schema' => [
                    'version' => 1,
                    'fields' => [
                        ['key' => 'email', 'type' => 'email', 'label' => 'Email'],
                        [
                            'key' => 'row_1',
                            'type' => 'row',
                            'label' => 'Row',
                            'fields' => [
                                ['key' => 'email', 'type' => 'email', 'label' => 'Backup email'],
                                ['key' => 'phone', 'type' => 'text', 'label' => 'Phone'],
                            ],
                        ],
                    ],
                ],
            ]))
            ->assertSessionHasErrors([
                'schema.fields.1.fields.0.key' => __('form-builder::form-builder.messages.duplicate_key', ['key' => 'email']),
            ]);

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_a_choice_field_inside_a_row_still_needs_options(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'schema' => [
                    'version' => 1,
                    'fields' => [
                        [
                            'key' => 'row_1',
                            'type' => 'row',
                            'label' => 'Row',
                            'fields' => [
                                ['key' => 'first_name', 'type' => 'text', 'label' => 'First name'],
                                ['key' => 'topic', 'type' => 'radio', 'label' => 'Topic'],
                            ],
                        ],
                    ],
                ],
            ]))
            ->assertSessionHasErrors([
                'schema.fields.0.fields.1.options' => __('form-builder::form-builder.messages.required_options', ['field' => 'Topic']),
            ]);

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_bounds_inside_a_row_are_checked(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api.forms.store'), $this->payload([
                'schema' => [
                    'version' => 1,
                    'fields' => [
                        [
                            'key' => 'row_1',
                            'type' => 'row',
                            'label' => 'Row',
                            'fields' => [
                                ['key' => 'first_name', 'type' => 'text', 'label' => 'First name'],
                                ['key' => 'age', 'type' => 'number', 'label' => 'Age', 'min' => 18, 'max' => 10],
                            ],
                        ],
                    ],
                ],
            ]))
            ->assertSessionHasErrors([
                'schema.fields.0.fields.1.max' => __('form-builder::form-builder.messages.bounds', ['field' => 'Age']),
            ]);

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_guests_cannot_access_the_form_admin_routes(): void
    {
        $this->getJson(route('admin.api.forms.index'))
            ->assertUnauthorized();

        $this->post(route('admin.api.forms.store'), $this->payload())
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_users_cannot_access_the_form_admin_routes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson(route('admin.api.forms.index'))
            ->assertForbidden();
    }

    public function test_an_admin_without_form_permissions_cannot_manage_forms(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson(route('admin.api.forms.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('admin.api.forms.store'), $this->payload())
            ->assertForbidden();

        $this->assertDatabaseCount('forms', 0);
    }

    public function test_an_admin_without_delete_permission_cannot_delete_a_form(): void
    {
        $form = Form::factory()->create();
        $user = $this->admin([
            'view-any-form',
            'view-form',
            'create-form',
            'update-form',
        ]);

        $this->actingAs($user)
            ->delete(route('admin.api.forms.destroy', $form))
            ->assertForbidden();

        $this->assertDatabaseHas('forms', ['id' => $form->id]);
    }
}
