import { Head, Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { EmptyRow, Table, Td, Th } from '@/components/rental/data-table';
import { Field } from '@/components/rental/field';
import { StatusBadge } from '@/components/rental/status-badge';
import { Button, buttonVariants } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useMoney } from '@/hooks/use-money';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';

interface Props {
    property: { id: number; name: string; address: string | null };
    units: { id: number; label: string; rent_amount: number; occupied: boolean; tenant: string | null }[];
    managers: { id: number; name: string; email: string }[];
    canManageStaff: boolean;
}

export default function PropertyShow({ property, units, managers, canManageStaff }: Props) {
    const money = useMoney();
    const unitForm = useForm({ label: '', rent_amount: '' });
    const managerForm = useForm({ name: '', email: '' });

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Properties', href: '/properties' },
        { title: property.name, href: `/properties/${property.id}` },
    ];

    const addUnit = (e: FormEvent) => {
        e.preventDefault();
        unitForm.post(`/properties/${property.id}/units`, { preserveScroll: true, onSuccess: () => unitForm.reset() });
    };

    const addManager = (e: FormEvent) => {
        e.preventDefault();
        managerForm.post(`/properties/${property.id}/managers`, { preserveScroll: true, onSuccess: () => managerForm.reset() });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={property.name} />
            <div className="flex flex-col gap-8 p-4">
                <div>
                    <h1 className="text-xl font-semibold">{property.name}</h1>
                    <p className="text-sm text-muted-foreground">{property.address ?? 'No address'}</p>
                </div>

                <section className="grid gap-3">
                    <h2 className="font-medium">Units</h2>
                    <Table>
                        <thead>
                            <tr>
                                <Th>Unit</Th>
                                <Th>Rent</Th>
                                <Th>Status</Th>
                                <Th>Tenant</Th>
                                <Th />
                            </tr>
                        </thead>
                        <tbody>
                            {units.length === 0 && <EmptyRow colSpan={5}>Add your first unit below.</EmptyRow>}
                            {units.map((u) => (
                                <tr key={u.id}>
                                    <Td className="font-medium">{u.label}</Td>
                                    <Td>{money(u.rent_amount)}</Td>
                                    <Td>
                                        <StatusBadge value={u.occupied ? 'occupied' : 'vacant'} />
                                    </Td>
                                    <Td>{u.tenant ?? '-'}</Td>
                                    <Td className="text-right">
                                        {!u.occupied && (
                                            <Link href={`/leases/create?unit_id=${u.id}`} className={buttonVariants({ size: 'sm', variant: 'outline' })}>Create lease</Link>
                                        )}
                                    </Td>
                                </tr>
                            ))}
                        </tbody>
                    </Table>

                    <form onSubmit={addUnit} className="grid max-w-xl gap-4 rounded-lg border p-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                        <Field label="Unit label" error={unitForm.errors.label}>
                            <Input value={unitForm.data.label} onChange={(e) => unitForm.setData('label', e.target.value)} placeholder="A1" />
                        </Field>
                        <Field label="Monthly rent" error={unitForm.errors.rent_amount}>
                            <Input type="number" step="0.01" min="0" value={unitForm.data.rent_amount} onChange={(e) => unitForm.setData('rent_amount', e.target.value)} />
                        </Field>
                        <Button type="submit" disabled={unitForm.processing}>
                            Add unit
                        </Button>
                    </form>
                </section>

                {canManageStaff && (
                    <section className="grid gap-3">
                        <h2 className="font-medium">Managers and caretakers</h2>
                        <Table>
                            <thead>
                                <tr>
                                    <Th>Name</Th>
                                    <Th>Email</Th>
                                    <Th />
                                </tr>
                            </thead>
                            <tbody>
                                {managers.length === 0 && <EmptyRow colSpan={3}>No managers assigned. Tickets go straight to you.</EmptyRow>}
                                {managers.map((m) => (
                                    <tr key={m.id}>
                                        <Td>{m.name}</Td>
                                        <Td>{m.email}</Td>
                                        <Td className="text-right">
                                            <Button size="sm" variant="ghost" onClick={() => router.delete(`/properties/${property.id}/managers/${m.id}`, { preserveScroll: true })}>
                                                Remove
                                            </Button>
                                        </Td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>

                        <form onSubmit={addManager} className="grid max-w-xl gap-4 rounded-lg border p-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                            <Field label="Name" error={managerForm.errors.name}>
                                <Input value={managerForm.data.name} onChange={(e) => managerForm.setData('name', e.target.value)} />
                            </Field>
                            <Field label="Email" error={managerForm.errors.email}>
                                <Input type="email" value={managerForm.data.email} onChange={(e) => managerForm.setData('email', e.target.value)} />
                            </Field>
                            <Button type="submit" disabled={managerForm.processing}>
                                Send invite
                            </Button>
                        </form>
                    </section>
                )}
            </div>
        </AppLayout>
    );
}
