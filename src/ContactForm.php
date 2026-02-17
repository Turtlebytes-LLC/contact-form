<?php

declare(strict_types=1);

namespace TurtleBytes\ContactForm;

use TurtleBytes\ContactForm\Enums\ContactStatus;
use TurtleBytes\ContactForm\Models\ContactSubmission;

class ContactForm
{
    public static function submit(array $data): ContactSubmission
    {
        return ContactSubmission::create([
            'name'         => $data['name'],
            'email'        => $data['email'],
            'phone'        => $data['phone'] ?? null,
            'subject'      => $data['subject'] ?? null,
            'message'      => $data['message'],
            'status'       => ContactStatus::New->value,
            'ip_address'   => $data['ip_address'] ?? request()?->ip(),
            'user_agent'   => $data['user_agent'] ?? request()?->userAgent(),
            'source'       => $data['source'] ?? null,
            'spam_score'   => $data['spam_score'] ?? null,
            'spam_reasons' => $data['spam_reasons'] ?? null,
            'is_spam'      => $data['is_spam'] ?? false,
        ]);
    }
}
