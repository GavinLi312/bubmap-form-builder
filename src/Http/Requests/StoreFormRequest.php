<?php

namespace Bubmap\FormBuilder\Http\Requests;

/**
 * The payload a new form is saved from. The shape is shared with the update
 * request; the difference is the verb and the route the panel sent it through.
 */
class StoreFormRequest extends BaseFormRequest {}
