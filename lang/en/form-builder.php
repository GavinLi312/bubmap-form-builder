<?php

/*
 * The package's own vocabulary: field type names and status labels. Page copy
 * belongs to the host, not here.
 */
return [

    'fields' => [
        'text' => 'Short text',
        'textarea' => 'Long text',
        'email' => 'Email address',
        'number' => 'Number',
        'select' => 'Dropdown',
        'radio' => 'Single choice',
        'checkboxes' => 'Multiple choice',
        'consent' => 'Consent checkbox',
        'date' => 'Date',
        'row' => 'Row',
    ],

    'form_status' => [
        'draft' => 'Draft',
        'published' => 'Published',
        'archived' => 'Archived',
    ],

    'submission_status' => [
        'new' => 'New',
        'read' => 'Read',
        'archived' => 'Archived',
        'spam' => 'Spam',
    ],

    // The grid's row menu. Page copy belongs to the host; the labels the
    // package's own resource attaches to an action are its vocabulary.
    'actions' => [
        'edit' => 'Edit',
        'preview' => 'Preview',
        'view' => 'View',
        'submissions' => 'Submissions',
        'delete' => 'Delete',
    ],

    'answers' => [
        'yes' => 'Yes',
    ],

    'messages' => [
        'created' => 'Form created successfully',
        'updated' => 'Form updated successfully',
        'deleted' => 'Form deleted successfully',
        'required_options' => 'The ":field" field needs at least one option.',
        'duplicate_option' => 'The ":field" field lists one option value twice.',
        'bounds' => 'The minimum of ":field" cannot be greater than its maximum.',
        'publish_requires_fields' => 'A form needs at least one field before it can be published.',
        'closes_before_opens' => 'The closing date cannot be earlier than the opening date.',
        'duplicate_key' => 'The key ":key" is already used by another field.',
        'fields_only_on_row' => 'Only a row can hold other fields.',
        'row_requires_fields' => 'A row needs at least one field inside it.',
        'row_too_many_fields' => 'A row holds at most :max fields.',
        'row_cannot_nest' => 'A row cannot be placed inside another row.',
        'submitted' => 'Thank you — your submission has been received.',
        'rejected' => 'This submission could not be accepted.',
        'turnstile_failed' => 'We could not confirm you are a person. Please complete the verification and try again.',
        'turnstile_not_configured' => 'Bot verification needs the Turnstile site key and secret key to be configured first.',
        'submission_updated' => 'Submission updated successfully',
    ],

    'mail' => [
        'subject' => 'New submission: :form',
        'heading' => 'New form submission',
    ],

];
