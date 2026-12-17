<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class TicketController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $tickets = Ticket::query()
            ->visibleTo($user)
            ->with(['unit:id,label,property_id', 'unit.property:id,name', 'tenant:id,name', 'assignee:id,name'])
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (Ticket $t): array => [
                'id' => $t->id,
                'title' => $t->title,
                'status' => $t->status->value,
                'status_label' => $t->status->label(),
                'priority' => $t->priority->value,
                'unit' => "{$t->unit->property->name} / {$t->unit->label}",
                'tenant' => $t->tenant?->name,
                'assignee' => $t->assignee?->name,
                'escalated' => $t->escalated_at !== null,
                'created_at' => $t->created_at->toDateString(),
            ]);

        return Inertia::render('tickets/index', [
            'tickets' => $tickets,
            'canCreate' => $user->can('create', Ticket::class),
            'priorities' => collect(TicketPriority::cases())->map(fn ($p) => ['value' => $p->value, 'label' => $p->label()]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Ticket::class);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
        ]);

        $user = $request->user();
        $tenant = $user->tenantProfile;
        $lease = $tenant?->activeLease()->first();

        if ($lease === null) {
            throw ValidationException::withMessages(['title' => 'You need an active lease before you can report an issue.']);
        }

        $ticket = Ticket::query()->create($data + [
            'unit_id' => $lease->unit_id,
            'tenant_id' => $tenant->id,
            'created_by' => $user->id,
            'status' => TicketStatus::Open,
        ]);

        return to_route('tickets.show', $ticket);
    }

    public function show(Request $request, Ticket $ticket): Response
    {
        Gate::authorize('view', $ticket);

        $user = $request->user();
        $ticket->load(['unit.property.owner:id,name', 'unit.property.managers:id,name', 'tenant:id,name', 'assignee:id,name', 'comments.user:id,name']);

        $canManage = $user->can('manage', $ticket);

        return Inertia::render('tickets/show', [
            'ticket' => [
                'id' => $ticket->id,
                'title' => $ticket->title,
                'description' => $ticket->description,
                'status' => $ticket->status->value,
                'status_label' => $ticket->status->label(),
                'priority' => $ticket->priority->value,
                'unit' => "{$ticket->unit->property->name} / {$ticket->unit->label}",
                'tenant' => $ticket->tenant?->name,
                'assignee' => $ticket->assignee?->name,
                'escalated' => $ticket->escalated_at !== null,
                'created_at' => $ticket->created_at->toDateTimeString(),
            ],
            'comments' => $ticket->comments->map(fn ($c): array => [
                'id' => $c->id,
                'author' => $c->user?->name ?? 'System',
                'body' => $c->body,
                'is_event' => $c->is_event,
                'created_at' => $c->created_at->toDateTimeString(),
            ]),
            'canManage' => $canManage,
            'canEscalate' => $user->can('escalate', $ticket),
            'transitions' => $canManage
                ? collect($ticket->status->allowedTransitions())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()])
                : [],
            'assignees' => $canManage ? $this->assignees($ticket) : [],
        ]);
    }

    public function status(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('manage', $ticket);

        $data = $request->validate(['status' => ['required', Rule::enum(TicketStatus::class)]]);

        $ticket->transitionTo(TicketStatus::from($data['status']), $request->user());

        return back();
    }

    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('manage', $ticket);

        $allowed = collect($this->assignees($ticket))->pluck('id')->all();

        $data = $request->validate(['assignee_id' => ['required', Rule::in($allowed)]]);

        $ticket->assignTo(User::query()->findOrFail($data['assignee_id']), $request->user());

        return back();
    }

    public function escalate(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('escalate', $ticket);

        $ticket->escalate($request->user());

        return back();
    }

    public function comment(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('view', $ticket);

        $data = $request->validate(['body' => ['required', 'string', 'max:3000']]);

        $ticket->comments()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);

        return back();
    }

    /** The owner and managers of the ticket's property. @return list<array{id:int,name:string}> */
    private function assignees(Ticket $ticket): array
    {
        $property = $ticket->unit->property->loadMissing(['owner:id,name', 'managers:id,name']);

        return collect([$property->owner])
            ->merge($property->managers)
            ->map(fn (User $u): array => ['id' => $u->id, 'name' => $u->name])
            ->values()
            ->all();
    }
}
