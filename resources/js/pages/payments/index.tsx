import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { EmptyRow, Table, Td, Th } from '@/components/rental/data-table';
import { Field, selectClass } from '@/components/rental/field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useMoney } from '@/hooks/use-money';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';

interface Option {
    value: string;
    label: string;
}

interface Props {
    leases: { id: number; label: string; reference: string; balance: number }[];
    payments: { id: number; paid_at: string; tenant: string; unit: string; amount: number; method: string; source: string; reference: string | null }[];
    methods: Option[];
    chargeTypes: Option[];
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Payments', href: '/payments' }];
const today = () => new Date().toISOString().slice(0, 10);

export default function PaymentsIndex({ leases, payments, methods, chargeTypes }: Props) {
    const money = useMoney();

    const payment = useForm({ lease_id: '', amount: '', method: methods[0]?.value ?? '', paid_at: today(), reference: '', notes: '' });
    const charge = useForm({
        lease_id: '',
        type: chargeTypes[0]?.value ?? '',
        period: today().slice(0, 7),
        amount: '',
        due_date: today(),
        description: '',
    });

    const submitPayment = (e: FormEvent) => {
        e.preventDefault();
        payment.post('/payments', { preserveScroll: true, onSuccess: () => payment.reset('amount', 'reference', 'notes') });
    };

    const submitCharge = (e: FormEvent) => {
        e.preventDefault();
        charge.post('/charges', { preserveScroll: true, onSuccess: () => charge.reset('amount', 'description') });
    };

    const leaseSelect = (value: string, onChange: (v: string) => void) => (
        <select className={selectClass} value={value} onChange={(e) => onChange(e.target.value)}>
            <option value="">Choose a lease</option>
            {leases.map((l) => (
                <option key={l.id} value={l.id}>
                    {l.label}
                </option>
            ))}
        </select>
    );

    const selected = leases.find((l) => String(l.id) === payment.data.lease_id);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Payments" />
            <div className="flex flex-col gap-8 p-4">
                <div className="grid gap-6 lg:grid-cols-2">
                    <form onSubmit={submitPayment} className="grid gap-4 rounded-lg border p-4 sm:grid-cols-2">
                        <h2 className="font-medium sm:col-span-2">Record a payment</h2>
                        <div className="sm:col-span-2">
                            <Field label="Lease" error={payment.errors.lease_id}>
                                {leaseSelect(payment.data.lease_id, (v) => payment.setData('lease_id', v))}
                            </Field>
                            {selected && (
                                <p className="mt-1.5 text-xs text-muted-foreground">
                                    Balance {money(selected.balance)} · Reference {selected.reference}
                                </p>
                            )}
                        </div>
                        <Field label="Amount" error={payment.errors.amount}>
                            <Input type="number" step="0.01" min="0" value={payment.data.amount} onChange={(e) => payment.setData('amount', e.target.value)} />
                        </Field>
                        <Field label="Method" error={payment.errors.method}>
                            <select className={selectClass} value={payment.data.method} onChange={(e) => payment.setData('method', e.target.value)}>
                                {methods.map((m) => (
                                    <option key={m.value} value={m.value}>
                                        {m.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Date paid" error={payment.errors.paid_at}>
                            <Input type="date" value={payment.data.paid_at} onChange={(e) => payment.setData('paid_at', e.target.value)} />
                        </Field>
                        <Field label="Transaction reference" error={payment.errors.reference}>
                            <Input value={payment.data.reference} onChange={(e) => payment.setData('reference', e.target.value)} />
                        </Field>
                        <Button type="submit" disabled={payment.processing} className="w-fit">
                            Record payment
                        </Button>
                    </form>

                    <form onSubmit={submitCharge} className="grid gap-4 rounded-lg border p-4 sm:grid-cols-2">
                        <h2 className="font-medium sm:col-span-2">Add a water or sanitation charge</h2>
                        <div className="sm:col-span-2">
                            <Field label="Lease" error={charge.errors.lease_id}>
                                {leaseSelect(charge.data.lease_id, (v) => charge.setData('lease_id', v))}
                            </Field>
                        </div>
                        <Field label="Type" error={charge.errors.type}>
                            <select className={selectClass} value={charge.data.type} onChange={(e) => charge.setData('type', e.target.value)}>
                                {chargeTypes.map((t) => (
                                    <option key={t.value} value={t.value}>
                                        {t.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="For month" error={charge.errors.period}>
                            <Input type="month" value={charge.data.period} onChange={(e) => charge.setData('period', e.target.value)} />
                        </Field>
                        <Field label="Amount" error={charge.errors.amount}>
                            <Input type="number" step="0.01" min="0" value={charge.data.amount} onChange={(e) => charge.setData('amount', e.target.value)} />
                        </Field>
                        <Field label="Due date" error={charge.errors.due_date}>
                            <Input type="date" value={charge.data.due_date} onChange={(e) => charge.setData('due_date', e.target.value)} />
                        </Field>
                        <Button type="submit" disabled={charge.processing} className="w-fit">
                            Add charge
                        </Button>
                    </form>
                </div>

                <section className="grid gap-3">
                    <h2 className="font-medium">Recent payments</h2>
                    <Table>
                        <thead>
                            <tr>
                                <Th>Date</Th>
                                <Th>Tenant</Th>
                                <Th>Unit</Th>
                                <Th>Method</Th>
                                <Th>Reference</Th>
                                <Th className="text-right">Amount</Th>
                            </tr>
                        </thead>
                        <tbody>
                            {payments.length === 0 && <EmptyRow colSpan={6}>No payments recorded yet.</EmptyRow>}
                            {payments.map((p) => (
                                <tr key={p.id}>
                                    <Td>{p.paid_at}</Td>
                                    <Td>{p.tenant}</Td>
                                    <Td>{p.unit}</Td>
                                    <Td>{p.source === 'bank' ? 'Bank feed' : p.method}</Td>
                                    <Td>{p.reference ?? '-'}</Td>
                                    <Td className="text-right tabular-nums">{money(p.amount)}</Td>
                                </tr>
                            ))}
                        </tbody>
                    </Table>
                </section>
            </div>
        </AppLayout>
    );
}
