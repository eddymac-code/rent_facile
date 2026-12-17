<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Ticket extends Model
{
    protected $fillable = [
        'unit_id', 'tenant_id', 'created_by', 'assigned_to', 'title', 'description',
        'priority', 'status', 'escalated_at', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'escalated_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class)->oldest();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value]);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isStaff()) {
            return $query->whereHas('unit', fn (Builder $u) => $u->visibleTo($user));
        }

        return $query->whereHas('tenant', fn (Builder $t) => $t->where('user_id', $user->id));
    }

    public function transitionTo(TicketStatus $to, User $by): void
    {
        if (! $this->status->canTransitionTo($to)) {
            throw ValidationException::withMessages([
                'status' => "A {$this->status->label()} ticket cannot move to {$to->label()}.",
            ]);
        }

        $from = $this->status;

        $this->forceFill([
            'status' => $to,
            'resolved_at' => match ($to) {
                TicketStatus::Resolved => now(),
                TicketStatus::InProgress, TicketStatus::Assigned, TicketStatus::Open => null,
                default => $this->resolved_at,
            },
        ])->save();

        $this->logEvent($by, "Status changed from {$from->label()} to {$to->label()}.");
    }

    public function assignTo(User $assignee, User $by): void
    {
        $this->assigned_to = $assignee->id;

        if ($this->status === TicketStatus::Open) {
            $this->status = TicketStatus::Assigned;
        }

        $this->save();
        $this->logEvent($by, "Assigned to {$assignee->name}.");
    }

    /** Escalation hands the ticket up to the property owner. */
    public function escalate(User $by): void
    {
        $owner = $this->unit->property->owner;

        $this->forceFill([
            'assigned_to' => $owner->id,
            'escalated_at' => now(),
            'status' => $this->status === TicketStatus::Open ? TicketStatus::Assigned : $this->status,
        ])->save();

        $this->logEvent($by, "Escalated to {$owner->name}.");
    }

    private function logEvent(User $by, string $body): void
    {
        $this->comments()->create(['user_id' => $by->id, 'body' => $body, 'is_event' => true]);
    }
}
