import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { EmptyRow, Table, Td, Th } from '@/components/rental/data-table';
import { Field } from '@/components/rental/field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';

interface Props {
    tenants: {
        id: number;
        name: string;
        phone: string | null;
        email: string | null;
        has_login: boolean;
        unit: string | null;
        property: string | null;
    }[];
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Tenants', href: '/tenants' }];

export default function TenantsIndex({ tenants }: Props) {
    const form = useForm({ name: '', phone: '', email: '', id_number: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/tenants', { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Tenants" />
            <div className="flex flex-col gap-6 p-4">
                <Table>
                    <thead>
                        <tr>
                            <Th>Name</Th>
                            <Th>Contact</Th>
                            <Th>Unit</Th>
                            <Th>Portal</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {tenants.length === 0 && <EmptyRow colSpan={4}>No tenants yet. Add one below, then create a lease.</EmptyRow>}
                        {tenants.map((t) => (
                            <tr key={t.id}>
                                <Td className="font-medium">{t.name}</Td>
                                <Td>
                                    {t.phone ?? '-'}
                                    {t.email && <div className="text-xs text-muted-foreground">{t.email}</div>}
                                </Td>
                                <Td>{t.unit ? `${t.property} / ${t.unit}` : 'No active lease'}</Td>
                                <Td>
                                    {t.has_login ? (
                                        'Has login'
                                    ) : (
                                        <Button size="sm" variant="outline" disabled={!t.email} onClick={() => router.post(`/tenants/${t.id}/invite`, {}, { preserveScroll: true })}>
                                            Invite
                                        </Button>
                                    )}
                                </Td>
                            </tr>
                        ))}
                    </tbody>
                </Table>

                <form onSubmit={submit} className="grid max-w-xl gap-4 rounded-lg border p-4 sm:grid-cols-2">
                    <h2 className="font-medium sm:col-span-2">Add a tenant</h2>
                    <Field label="Full name" error={form.errors.name}>
                        <Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                    </Field>
                    <Field label="Phone" error={form.errors.phone}>
                        <Input value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} />
                    </Field>
                    <Field label="Email (needed to invite them to log in)" error={form.errors.email}>
                        <Input type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                    </Field>
                    <Field label="ID number" error={form.errors.id_number}>
                        <Input value={form.data.id_number} onChange={(e) => form.setData('id_number', e.target.value)} />
                    </Field>
                    <Button type="submit" disabled={form.processing} className="w-fit">
                        Add tenant
                    </Button>
                </form>
            </div>
        </AppLayout>
    );
}
