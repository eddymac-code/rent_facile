import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { EmptyRow, Table, Td, Th } from '@/components/rental/data-table';
import { Field, selectClass, textareaClass } from '@/components/rental/field';
import { StatusBadge } from '@/components/rental/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';

interface Props {
    tickets: {
        id: number;
        title: string;
        status: string;
        status_label: string;
        priority: string;
        unit: string;
        tenant: string | null;
        assignee: string | null;
        escalated: boolean;
        created_at: string;
    }[];
    canCreate: boolean;
    priorities: { value: string; label: string }[];
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Tickets', href: '/tickets' }];

export default function TicketsIndex({ tickets, canCreate, priorities }: Props) {
    const form = useForm({ title: '', description: '', priority: 'medium' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/tickets');
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Tickets" />
            <div className="flex flex-col gap-6 p-4">
                {canCreate && (
                    <form onSubmit={submit} className="grid max-w-xl gap-4 rounded-lg border p-4">
                        <h2 className="font-medium">Report a problem with your unit</h2>
                        <Field label="What's wrong?" error={form.errors.title}>
                            <Input value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} placeholder="Kitchen tap is leaking" />
                        </Field>
                        <Field label="Details" error={form.errors.description}>
                            <textarea className={textareaClass} value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} />
                        </Field>
                        <Field label="How urgent is it?" error={form.errors.priority}>
                            <select className={selectClass} value={form.data.priority} onChange={(e) => form.setData('priority', e.target.value)}>
                                {priorities.map((p) => (
                                    <option key={p.value} value={p.value}>
                                        {p.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Button type="submit" disabled={form.processing} className="w-fit">
                            Send report
                        </Button>
                    </form>
                )}

                <Table>
                    <thead>
                        <tr>
                            <Th>Issue</Th>
                            <Th>Unit</Th>
                            <Th>Priority</Th>
                            <Th>Status</Th>
                            <Th>Assigned to</Th>
                            <Th>Reported</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {tickets.length === 0 && <EmptyRow colSpan={6}>No tickets.</EmptyRow>}
                        {tickets.map((t) => (
                            <tr key={t.id}>
                                <Td className="font-medium">
                                    <Link href={`/tickets/${t.id}`} className="hover:underline">
                                        {t.title}
                                    </Link>
                                    {t.escalated && <span className="ml-2 text-xs text-destructive">Escalated</span>}
                                </Td>
                                <Td>
                                    {t.unit}
                                    {t.tenant && <div className="text-xs text-muted-foreground">{t.tenant}</div>}
                                </Td>
                                <Td>
                                    <StatusBadge value={t.priority} />
                                </Td>
                                <Td>
                                    <StatusBadge value={t.status} label={t.status_label} />
                                </Td>
                                <Td>{t.assignee ?? '-'}</Td>
                                <Td>{t.created_at}</Td>
                            </tr>
                        ))}
                    </tbody>
                </Table>
            </div>
        </AppLayout>
    );
}
