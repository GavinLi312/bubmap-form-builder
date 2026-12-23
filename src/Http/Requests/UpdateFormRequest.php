<?php

namespace Bubmap\FormBuilder\Http\Requests;

/**
 * The payload an existing form is saved from. The shape is shared with the
 * store request; uniqueness of the slug is the sluggable plugin's job, not a
 * validation rule.
 */
class UpdateFormRequest extends BaseFormRequest {}
