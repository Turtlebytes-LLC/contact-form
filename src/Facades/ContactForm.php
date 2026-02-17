<?php

declare(strict_types=1);

namespace TurtleBytes\ContactForm\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \TurtleBytes\ContactForm\Models\ContactSubmission submit(array $data)
 */
class ContactForm extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \TurtleBytes\ContactForm\ContactForm::class;
    }
}
