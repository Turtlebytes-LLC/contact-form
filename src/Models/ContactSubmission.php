<?php

declare(strict_types=1);

namespace TurtleBytes\ContactForm\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use TurtleBytes\ContactForm\Enums\ContactStatus;

class ContactSubmission extends Model
{
    use SoftDeletes;

    protected $attributes = [
        'status'  => ContactStatus::New->value,
        'is_spam' => false,
    ];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'subject',
        'message',
        'status',
        'ip_address',
        'user_agent',
        'source',
        'spam_score',
        'spam_reasons',
        'is_spam',
        'internal_notes',
        'read_at',
        'responded_at',
        'responded_by',
    ];

    public function getTable(): string
    {
        return (string) config('contact-form.table', 'contact_submissions');
    }

    public function markAsRead(): bool
    {
        if (!$this->isNew()) {
            return false;
        }

        $this->status = ContactStatus::Read;
        $this->read_at = now();

        return $this->save();
    }

    public function markAsResponded(?int $userId = null): bool
    {
        if (in_array($this->statusValue(), [ContactStatus::Responded->value, ContactStatus::Archived->value, ContactStatus::Spam->value], true)) {
            return false;
        }

        if ($this->read_at === null) {
            $this->read_at = now();
        }

        $this->status = ContactStatus::Responded;
        $this->responded_at = now();
        $this->responded_by = $userId;

        return $this->save();
    }

    public function markAsSpam(): bool
    {
        if ($this->statusValue() === ContactStatus::Spam->value && $this->is_spam) {
            return false;
        }

        $this->status = ContactStatus::Spam;
        $this->is_spam = true;

        return $this->save();
    }

    public function archive(): bool
    {
        if ($this->statusValue() === ContactStatus::Archived->value) {
            return false;
        }

        $this->status = ContactStatus::Archived;

        return $this->save();
    }

    public function isNew(): bool
    {
        return $this->statusValue() === ContactStatus::New->value;
    }

    public function scopeNew(Builder $query): Builder
    {
        return $query->where('status', ContactStatus::New->value);
    }

    public function scopeUnresponded(Builder $query): Builder
    {
        return $query->whereNull('responded_at');
    }

    public function scopeNotSpam(Builder $query): Builder
    {
        return $query
            ->where('is_spam', false)
            ->where('status', '!=', ContactStatus::Spam->value);
    }

    public function scopeSpam(Builder $query): Builder
    {
        return $query->where(fn (Builder $builder): Builder => $builder
            ->where('is_spam', true)
            ->orWhere('status', ContactStatus::Spam->value)
        );
    }

    protected function casts(): array
    {
        return [
            'status'       => ContactStatus::class,
            'spam_score'   => 'float',
            'spam_reasons' => 'array',
            'is_spam'      => 'bool',
            'read_at'      => 'datetime',
            'responded_at' => 'datetime',
            'responded_by' => 'integer',
            'deleted_at'   => 'datetime',
        ];
    }

    private function statusValue(): ?string
    {
        if ($this->status instanceof ContactStatus) {
            return $this->status->value;
        }

        return is_string($this->status) ? $this->status : null;
    }
}
