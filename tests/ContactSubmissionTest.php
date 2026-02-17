<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use TurtleBytes\ContactForm\ContactForm;
use TurtleBytes\ContactForm\Enums\ContactStatus;
use TurtleBytes\ContactForm\Models\ContactSubmission;

it('creates a contact submission with all fields', function (): void {
    $submission = ContactSubmission::create([
        'name'           => 'Jane Doe',
        'email'          => 'jane@example.com',
        'phone'          => '555-1234',
        'subject'        => 'Need pricing',
        'message'        => 'Please send pricing information.',
        'status'         => ContactStatus::New,
        'ip_address'     => '127.0.0.1',
        'user_agent'     => 'Pest Test Agent',
        'source'         => 'website',
        'spam_score'     => 12.5,
        'spam_reasons'   => ['contains link'],
        'is_spam'        => false,
        'internal_notes' => 'Follow up tomorrow',
        'read_at'        => now(),
        'responded_at'   => now()->addHour(),
        'responded_by'   => 42,
    ]);

    expect($submission->status)->toBe(ContactStatus::New)
        ->and($submission->spam_score)->toBe(12.5)
        ->and($submission->spam_reasons)->toBe(['contains link'])
        ->and($submission->responded_by)->toBe(42);
});

it('handles the status workflow', function (): void {
    $submission = ContactSubmission::create([
        'name'    => 'Jane Doe',
        'email'   => 'jane@example.com',
        'message' => 'Hello there',
    ]);

    expect($submission->isNew())->toBeTrue();

    expect($submission->markAsRead())->toBeTrue();
    $submission->refresh();
    expect($submission->status)->toBe(ContactStatus::Read)
        ->and($submission->read_at)->not->toBeNull();

    expect($submission->markAsResponded(7))->toBeTrue();
    $submission->refresh();
    expect($submission->status)->toBe(ContactStatus::Responded)
        ->and($submission->responded_at)->not->toBeNull()
        ->and($submission->responded_by)->toBe(7);

    expect($submission->archive())->toBeTrue();
    $submission->refresh();
    expect($submission->status)->toBe(ContactStatus::Archived);
});

it('enforces status guards for mark as read', function (): void {
    $submission = ContactSubmission::create([
        'name'    => 'Jane Doe',
        'email'   => 'jane@example.com',
        'message' => 'Hello there',
    ]);

    expect($submission->markAsRead())->toBeTrue();

    $firstReadAt = $submission->read_at;

    expect($submission->markAsRead())->toBeFalse();
    $submission->refresh();

    expect($submission->status)->toBe(ContactStatus::Read)
        ->and($submission->read_at?->toDateTimeString())->toBe($firstReadAt?->toDateTimeString());
});

it('marks a submission as spam', function (): void {
    $submission = ContactSubmission::create([
        'name'    => 'Spam Bot',
        'email'   => 'spam@example.com',
        'message' => 'Buy backlinks now',
    ]);

    expect($submission->markAsSpam())->toBeTrue();
    $submission->refresh();

    expect($submission->status)->toBe(ContactStatus::Spam)
        ->and($submission->is_spam)->toBeTrue();
});

it('returns expected records for scopes', function (): void {
    $new = ContactSubmission::create([
        'name'    => 'New Lead',
        'email'   => 'new@example.com',
        'message' => 'Fresh message',
    ]);

    $read = ContactSubmission::create([
        'name'    => 'Read Lead',
        'email'   => 'read@example.com',
        'message' => 'Read message',
    ]);
    $read->markAsRead();

    $responded = ContactSubmission::create([
        'name'    => 'Responded Lead',
        'email'   => 'responded@example.com',
        'message' => 'Responded message',
    ]);
    $responded->markAsResponded(3);

    $spam = ContactSubmission::create([
        'name'    => 'Spam Lead',
        'email'   => 'spam@example.com',
        'message' => 'Spam message',
    ]);
    $spam->markAsSpam();

    expect(ContactSubmission::query()->new()->pluck('id')->all())->toContain($new->id)
        ->and(ContactSubmission::query()->new()->pluck('id')->all())->not->toContain($read->id)
        ->and(ContactSubmission::query()->new()->pluck('id')->all())->not->toContain($responded->id)
        ->and(ContactSubmission::query()->unresponded()->pluck('id')->all())->toContain($new->id)
        ->and(ContactSubmission::query()->unresponded()->pluck('id')->all())->toContain($read->id)
        ->and(ContactSubmission::query()->unresponded()->pluck('id')->all())->toContain($spam->id)
        ->and(ContactSubmission::query()->unresponded()->pluck('id')->all())->not->toContain($responded->id)
        ->and(ContactSubmission::query()->notSpam()->pluck('id')->all())->toContain($new->id)
        ->and(ContactSubmission::query()->notSpam()->pluck('id')->all())->toContain($read->id)
        ->and(ContactSubmission::query()->notSpam()->pluck('id')->all())->not->toContain($spam->id)
        ->and(ContactSubmission::query()->spam()->pluck('id')->all())->toContain($spam->id)
        ->and(ContactSubmission::query()->spam()->pluck('id')->all())->not->toContain($new->id);
});

it('supports soft deletes', function (): void {
    $submission = ContactSubmission::create([
        'name'    => 'Delete Me',
        'email'   => 'delete@example.com',
        'message' => 'Please delete me',
    ]);

    $submission->delete();

    expect(ContactSubmission::query()->count())->toBe(0)
        ->and(ContactSubmission::withTrashed()->count())->toBe(1)
        ->and(ContactSubmission::withTrashed()->first()?->trashed())->toBeTrue();
});

it('submits through the package helper class', function (): void {
    $submission = ContactForm::submit([
        'name'         => 'Helper User',
        'email'        => 'helper@example.com',
        'message'      => 'Submitted through helper',
        'source'       => 'api',
        'spam_score'   => 2.1,
        'spam_reasons' => ['none'],
    ]);

    expect($submission)->toBeInstanceOf(ContactSubmission::class)
        ->and($submission->name)->toBe('Helper User')
        ->and($submission->source)->toBe('api')
        ->and($submission->status)->toBe(ContactStatus::New)
        ->and($submission->is_spam)->toBeFalse();
});

it('submits through the facade', function (): void {
    $submission = TurtleBytes\ContactForm\Facades\ContactForm::submit([
        'name'    => 'Facade User',
        'email'   => 'facade@example.com',
        'message' => 'Submitted through facade',
    ]);

    expect($submission)->toBeInstanceOf(ContactSubmission::class)
        ->and($submission->name)->toBe('Facade User');
});

it('uses configurable table name on the model', function (): void {
    config()->set('contact-form.table', 'custom_contact_entries');

    $model = new ContactSubmission;

    expect($model->getTable())->toBe('custom_contact_entries');
});

it('uses configured table name in migration', function (): void {
    expect(Schema::hasTable('contact_submissions'))->toBeTrue();
});
