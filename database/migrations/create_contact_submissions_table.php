<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use TurtleBytes\ContactForm\Enums\ContactStatus;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create((string) config('contact-form.table', 'contact_submissions'), function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('subject')->nullable();
            $table->text('message');
            $table->string('status')->default(ContactStatus::New->value);
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('source')->nullable();
            $table->float('spam_score')->nullable();
            $table->json('spam_reasons')->nullable();
            $table->boolean('is_spam')->default(false);
            $table->text('internal_notes')->nullable();
            $table->dateTime('read_at')->nullable();
            $table->dateTime('responded_at')->nullable();
            $table->unsignedBigInteger('responded_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists((string) config('contact-form.table', 'contact_submissions'));
    }
};
