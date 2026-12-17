import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Field, selectClass } from '@/components/rental/field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useMoney } from '@/hooks/use-money';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';

interface Props {
    units: { id: number; label: string; property: string; rent_amount: number }[];
    tenants: { id: number; name: string }[];
    selectedUnitId: number | null;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'New lease', href: '/leases/create' }];

export default function LeaseCreate({ units, tenants, selectedUnitId }: Props) {
    const money = useMoney();
    const initialUnit = units.find((u) => u.id === selectedUnitId);

    const form = useForm({
        unit_id: initialUnit ? String(initialUnit.id) : '',
        tenant_id: '',
        start_date: new Date().toISOString().slice(0, 10),
        end_date: '',
        rent_amount: initialUnit ? String(initialUnit.rent_amount / 100) : '',
        deposit_amount: '',
        due_day: '1',
    });

    const pickUnit = (id: string) => {
        const unit = units.find((u) => String(u.id) === id);
        form.setData((data) => ({ ...data, unit_id: id, rent_amount: unit ? String(unit.rent_amount / 100) : data.rent_amount }));
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/leases');
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="New lease" />
            <form onSubmit={submit} className="grid max-w-2xl gap-4 p-4 sm:grid-cols-2">
                <Field label="Vacant unit" error={form.errors.unit_id}>
                    <select className={selectClass} value={form.data.unit_id} onChange={(e) => pickUnit(e.target.value)}>
                        <option value="">Choose a unit</option>
                        {units.map((u) => (
                            <option key={u.id} value={u.id}>
                                {u.property} / {u.label} ({money(u.rent_amount)})
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label="Tenant" error={form.errors.tenant_id}>
                    <select className={selectClass} value={form.data.tenant_id} onChange={(e) => form.setData('tenant_id', e.target.value)}>
                        <option value="">Choose a tenant</option>
                        {tenants.map((t) => (
                            <option key={t.id} value={t.id}>
                                {t.name}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label="Start date" error={form.errors.start_date}>
                    <Input type="date" value={form.data.start_date} onChange={(e) => form.setData('start_date', e.target.value)} />
                </Field>
                <Field label="End date (optional)" error={form.errors.end_date}>
                    <Input type="date" value={form.data.end_date} onChange={(e) => form.setData('end_date', e.target.value)} />
                </Field>
                <Field label="Monthly rent" error={form.errors.rent_amount}>
                    <Input type="number" step="0.01" min="0" value={form.data.rent_amount} onChange={(e) => form.setData('rent_amount', e.target.value)} />
                </Field>
                <Field label="Deposit" error={form.errors.deposit_amount}>
                    <Input type="number" step="0.01" min="0" value={form.data.deposit_amount} onChange={(e) => form.setData('deposit_amount', e.target.value)} />
                </Field>
                <Field label="Rent due on day of month (1-28)" error={form.errors.due_day}>
                    <Input type="number" min="1" max="28" value={form.data.due_day} onChange={(e) => form.setData('due_day', e.target.value)} />
                </Field>
                <div className="sm:col-span-2">
                    <Button type="submit" disabled={form.processing}>
                        Create lease
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
