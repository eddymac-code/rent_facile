import { Head, router } from '@inertiajs/react';

import { EmptyRow, Table, Td, Th } from '@/components/rental/data-table';
import { Field, selectClass } from '@/components/rental/field';
import { StatCard } from '@/components/rental/stat-card';
import { StatusBadge } from '@/components/rental/status-badge';
import { Input } from '@/components/ui/input';
import { useMoney } from '@/hooks/use-money';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';

interface Props {
    month: string;
    propertyId: number | null;
    properties: { id: number; name: string }[];
    summary: { charged: number; paid: number; outstanding: number; units: number; occupied: number; vacant: number };
    rows: { lease_id: number; tenant: string; unit: string; charged: number; paid: number; balance: number; status: string }[];
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Monthly report', href: '/reports/monthly' }];

export default function MonthlyReport({ month, propertyId, properties, summary, rows }: Props) {
    const money = useMoney();

    const filter = (next: { month?: string; property_id?: string }) => {
        router.get(
            '/reports/monthly',
            { month, property_id: propertyId ?? '', ...next },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Monthly report" />
            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-end gap-4">
                    <Field label="Month">
                        <Input type="month" value={month} onChange={(e) => e.target.value && filter({ month: e.target.value })} />
                    </Field>
                    <Field label="Property">
                        <select className={selectClass} value={propertyId ?? ''} onChange={(e) => filter({ property_id: e.target.value })}>
                            <option value="">All properties</option>
                            {properties.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {p.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard label="Billed" value={money(summary.charged)} />
                    <StatCard label="Paid" value={money(summary.paid)} />
                    <StatCard label="Still owed" value={money(summary.outstanding)} />
                    <StatCard label="Occupancy today" value={`${summary.occupied} / ${summary.units}`} hint={`${summary.vacant} vacant`} />
                </div>

                <Table>
                    <thead>
                        <tr>
                            <Th>Tenant</Th>
                            <Th>Unit</Th>
                            <Th className="text-right">Billed</Th>
                            <Th className="text-right">Paid</Th>
                            <Th className="text-right">Balance</Th>
                            <Th>Status</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.length === 0 && <EmptyRow colSpan={6}>No charges for this month. Run rental:generate-charges or add charges on the Payments page.</EmptyRow>}
                        {rows.map((r) => (
                            <tr key={r.lease_id}>
                                <Td className="font-medium">{r.tenant}</Td>
                                <Td>{r.unit}</Td>
                                <Td className="text-right tabular-nums">{money(r.charged)}</Td>
                                <Td className="text-right tabular-nums">{money(r.paid)}</Td>
                                <Td className="text-right tabular-nums">{money(r.balance)}</Td>
                                <Td>
                                    <StatusBadge value={r.status} />
                                </Td>
                            </tr>
                        ))}
                    </tbody>
                </Table>
            </div>
        </AppLayout>
    );
}
