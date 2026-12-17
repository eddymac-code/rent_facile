import { Head, router, useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

import { Field, selectClass, textareaClass } from '@/components/rental/field';
import { StatusBadge } from '@/components/rental/status-badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';

interface Props {
    ticket: {
        id: number;
        title: string;
        description: string;
        status: string;
        status_label: string;
        priority: string;
        unit: string;
        tenant: string | null;
        assignee: string | null;
        escalated: boolean;
        created_at: string;
    };
    comments: { id: number; author: string; body: string; is_event: boolean; created_at: string }[];
    canManage: boolean;
    canEscalate: boolean;
    transitions: { value: string; label: string }[];
    assignees: { id: number; name: string }[];
}

export default function TicketShow({ ticket, comments, canManage, canEscalate, transitions, assignees }: Props) {
    const [status, setStatus] = useState(transitions[0]?.value ?? '');
    const [assignee, setAssignee] = useState('');
    const comment = useForm({ body: '' });

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Tickets', href: '/tickets' },
        { title: `#${ticket.id}`, href: `/tickets/${ticket.id}` },
    ];

    const post = (path: string, data: Record<string, string> = {}) =>
        router.post(`/tickets/${ticket.id}/${path}`, data, { preserveScroll: true });

    const addComment = (e: FormEvent) => {
        e.preventDefault();
        comment.post(`/tickets/${ticket.id}/comments`, { preserveScroll: true, onSuccess: () => comment.reset() });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={ticket.title} />
            <div className="grid gap-8 p-4 lg:grid-cols-[1fr_20rem]">
                <div className="grid content-start gap-6">
                    <div className="grid gap-2">
                        <h1 className="text-xl font-semibold">{ticket.title}</h1>
                        <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                            <StatusBadge value={ticket.status} label={ticket.status_label} />
                            <StatusBadge value={ticket.priority} />
                            <span>
                                {ticket.unit}
                                {ticket.tenant && `, ${ticket.tenant}`}
                            </span>
                        </div>
                        <p className="max-w-prose whitespace-pre-wrap pt-2">{ticket.description}</p>
                    </div>

                    <section className="grid gap-3">
                        <h2 className="font-medium">Activity</h2>
                        {comments.length === 0 && <p className="text-sm text-muted-foreground">No replies yet.</p>}
                        {comments.map((c) =>
                            c.is_event ? (
                                <p key={c.id} className="text-sm text-muted-foreground">
                                    {c.body} <span className="text-xs">({c.created_at})</span>
                                </p>
                            ) : (
                                <div key={c.id} className="max-w-prose rounded-lg border p-3 text-sm">
                                    <div className="mb-1 flex justify-between text-xs text-muted-foreground">
                                        <span className="font-medium text-foreground">{c.author}</span>
                                        <span>{c.created_at}</span>
                                    </div>
                                    <p className="whitespace-pre-wrap">{c.body}</p>
                                </div>
                            ),
                        )}
                        <form onSubmit={addComment} className="grid max-w-prose gap-3">
                            <Field label="Reply" error={comment.errors.body}>
                                <textarea className={textareaClass} value={comment.data.body} onChange={(e) => comment.setData('body', e.target.value)} />
                            </Field>
                            <Button type="submit" disabled={comment.processing} className="w-fit">
                                Send reply
                            </Button>
                        </form>
                    </section>
                </div>

                <aside className="grid content-start gap-4 text-sm">
                    <div className="grid gap-1">
                        <span className="text-muted-foreground">Assigned to</span>
                        <span>{ticket.assignee ?? 'Nobody yet'}</span>
                        {ticket.escalated && <span className="text-destructive">Escalated to the owner</span>}
                    </div>

                    {canManage && transitions.length > 0 && (
                        <Field label="Change status">
                            <div className="flex gap-2">
                                <select className={selectClass} value={status} onChange={(e) => setStatus(e.target.value)}>
                                    {transitions.map((t) => (
                                        <option key={t.value} value={t.value}>
                                            {t.label}
                                        </option>
                                    ))}
                                </select>
                                <Button variant="outline" onClick={() => post('status', { status })}>
                                    Update
                                </Button>
                            </div>
                        </Field>
                    )}

                    {canManage && (
                        <Field label="Assign to">
                            <div className="flex gap-2">
                                <select className={selectClass} value={assignee} onChange={(e) => setAssignee(e.target.value)}>
                                    <option value="">Choose someone</option>
                                    {assignees.map((a) => (
                                        <option key={a.id} value={a.id}>
                                            {a.name}
                                        </option>
                                    ))}
                                </select>
                                <Button variant="outline" disabled={!assignee} onClick={() => post('assign', { assignee_id: assignee })}>
                                    Assign
                                </Button>
                            </div>
                        </Field>
                    )}

                    {canEscalate && (
                        <Button variant="destructive" onClick={() => post('escalate')}>
                            Escalate to owner
                        </Button>
                    )}
                </aside>
            </div>
        </AppLayout>
    );
}
