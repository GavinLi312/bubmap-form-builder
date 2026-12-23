<?php

namespace Bubmap\FormBuilder\Models;

use Bubmap\FormBuilder\Data\FormSchemaData;
use Bubmap\FormBuilder\Enums\SubmissionStatus;
use Bubmap\FormBuilder\Factories\FormSubmissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One answer set filed against a form.
 *
 * `data` is keyed by the field keys the visitor answered; `schema_snapshot`
 * is the form's schema at that moment, so an entry stays readable after the
 * form is edited, reordered or trimmed.
 *
 * @property int $id
 * @property int $form_id
 * @property array<string, mixed> $data
 * @property FormSchemaData $schema_snapshot
 * @property SubmissionStatus $status
 * @property int|null $user_id
 * @property string|null $email
 * @property string|null $ip
 * @property string|null $user_agent
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Form $form
 */
class FormSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'form_id',
        'data',
        'schema_snapshot',
        'status',
        'user_id',
        'email',
        'ip',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'schema_snapshot' => FormSchemaData::class,
            'status' => SubmissionStatus::class,
        ];
    }

    public function getTable(): string
    {
        return (string) config('form-builder.tables.form_submissions', 'form_submissions');
    }

    /**
     * @return BelongsTo<Form, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'form_id');
    }

    /**
     * The model lives outside the host's own app namespace, so the
     * conventional factory name cannot be guessed from it.
     */
    protected static function newFactory(): FormSubmissionFactory
    {
        return FormSubmissionFactory::new();
    }
}
