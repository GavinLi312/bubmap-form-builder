<?php

namespace Bubmap\FormBuilder\Mail;

use Bubmap\FormBuilder\Models\Form;
use Bubmap\FormBuilder\Models\FormSubmission;
use Bubmap\FormBuilder\Support\AnswerFormatter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells a form's recipients a visitor answered it.
 *
 * The mailable is queued so a slow SMTP server never holds the visitor's
 * request open, and it carries the submission's own answers so a recipient
 * reads the entry without opening the admin panel.
 */
class SubmissionReceived extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public Form $form,
        public FormSubmission $submission,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('form-builder::form-builder.mail.subject', ['form' => $this->form->name]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'form-builder::mail.submission-received',
            with: [
                'formName' => $this->form->name,
                'submittedAt' => $this->submission->created_at?->toDateTimeString(),
                'rows' => app(AnswerFormatter::class)->rows($this->submission),
            ],
        );
    }
}
