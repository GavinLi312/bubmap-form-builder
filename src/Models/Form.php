<?php

namespace Bubmap\FormBuilder\Models;

use Bubmap\FormBuilder\Data\FormSchemaData;
use Bubmap\FormBuilder\Data\FormSettingsData;
use Bubmap\FormBuilder\Enums\FormStatus;
use Bubmap\FormBuilder\Factories\FormFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

/**
 * One admin-managed form: its fields, its settings and its lifecycle.
 *
 * The schema is one JSON document rather than a fields table, so an edit
 * saves in a single write. A submission carries its own snapshot of the
 * schema it was answered against and never reads this column back.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $description
 * @property FormStatus $status
 * @property FormSchemaData $schema
 * @property FormSettingsData $settings
 * @property Carbon|null $opens_at
 * @property Carbon|null $closes_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Form extends Model
{
    use HasFactory;
    use HasSlug;

    protected $fillable = [
        'slug',
        'name',
        'description',
        'status',
        'schema',
        'settings',
        'opens_at',
        'closes_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => FormStatus::class,
            'schema' => FormSchemaData::class,
            'settings' => FormSettingsData::class,
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
        ];
    }

    public function getTable(): string
    {
        return (string) config('form-builder.tables.forms', 'forms');
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            // A form keeps the slug it already has, so an edit to any other
            // field cannot move the public URL it answers on. Renaming is what
            // re-slugs, below.
            ->preventOverwrite();
    }

    /**
     * A rename is the only edit that re-slugs the form.
     *
     * The slug options keep whatever slug the model already carries, so an
     * edit to any other field leaves the address alone even when the name it
     * was derived from is free again. Dropping the attribute here is what lets
     * the package derive a fresh slug from the new name. It is removed rather
     * than set to null so a save the package declines to slug never writes
     * null into a not-null column.
     */
    protected static function booted(): void
    {
        static::saving(function (Form $form): void {
            if ($form->exists && $form->isDirty('name') && ! $form->isDirty('slug')) {
                unset($form->slug);
            }
        });
    }

    /**
     * @return HasMany<FormSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class, 'form_id');
    }

    /**
     * Whether a visitor would be shown the form right now.
     *
     * A published form can still be outside its window: a seasonal form opens
     * and closes by date without anyone having to remember to take it down.
     */
    public function isAcceptingSubmissions(): bool
    {
        if ($this->status !== FormStatus::Published) {
            return false;
        }

        $now = now();

        if ($this->opens_at !== null && $this->opens_at->isAfter($now)) {
            return false;
        }

        if ($this->closes_at !== null && $this->closes_at->isBefore($now)) {
            return false;
        }

        return true;
    }

    /**
     * The model lives outside the host's own app namespace, so the
     * conventional factory name cannot be guessed from it.
     */
    protected static function newFactory(): FormFactory
    {
        return FormFactory::new();
    }
}
