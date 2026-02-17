<?php

declare(strict_types=1);

use TurtleBytes\ContactForm\Enums\ContactStatus;

it('defines all expected enum cases', function (): void {
    $values = array_map(static fn (ContactStatus $status): string => $status->value, ContactStatus::cases());

    expect($values)->toBe([
        'new',
        'read',
        'responded',
        'archived',
        'spam',
    ]);
});

it('returns the expected labels', function (): void {
    expect(ContactStatus::New->label())->toBe('New')
        ->and(ContactStatus::Read->label())->toBe('Read')
        ->and(ContactStatus::Responded->label())->toBe('Responded')
        ->and(ContactStatus::Archived->label())->toBe('Archived')
        ->and(ContactStatus::Spam->label())->toBe('Spam');
});

it('returns the expected colors', function (): void {
    expect(ContactStatus::New->color())->toBe('danger')
        ->and(ContactStatus::Read->color())->toBe('warning')
        ->and(ContactStatus::Responded->color())->toBe('success')
        ->and(ContactStatus::Archived->color())->toBe('gray')
        ->and(ContactStatus::Spam->color())->toBe('red');
});
