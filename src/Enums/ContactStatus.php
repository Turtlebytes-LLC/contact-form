<?php

declare(strict_types=1);

namespace TurtleBytes\ContactForm\Enums;

enum ContactStatus: string
{
    case New = 'new';
    case Read = 'read';
    case Responded = 'responded';
    case Archived = 'archived';
    case Spam = 'spam';

    public function label(): string
    {
        return match ($this) {
            self::New       => 'New',
            self::Read      => 'Read',
            self::Responded => 'Responded',
            self::Archived  => 'Archived',
            self::Spam      => 'Spam',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::New       => 'danger',
            self::Read      => 'warning',
            self::Responded => 'success',
            self::Archived  => 'gray',
            self::Spam      => 'red',
        };
    }
}
