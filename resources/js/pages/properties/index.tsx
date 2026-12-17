import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Field } from '@/components/rental/field';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';

interface Props {
    properties: { id: number; name: string; address: string | null; units_count: number; occupied_count: number }[];
    canCreate: boolean;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Properties', href: '/properties' }];

export default function PropertiesIndex({ properties, canCreate }: Props) {
    const form = useForm({ name: '', address: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/properties');
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Properties" />
            <div className="flex flex-col gap-6 p-4">
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {properties.map((p) => (
                        <Link key={p.id} href={`/properties/${p.id}`}>
                            <Card className="transition-colors hover:bg-muted/40">
                                <CardHeader>
                                    <CardTitle className="text-base">{p.name}</CardTitle>
                                </CardHeader>
                                <CardContent className="grid gap-1 text-sm text-muted-foreground">
                                    <span>{p.address ?? 'No address'}</span>
                                    <span>
                                        {p.occupied_count} of {p.units_count} units occupied
                                    </span>
                                </CardContent>
                            </Card>
                        </Link>
                    ))}
                    {properties.length === 0 && <p className="text-muted-foreground">No properties yet.</p>}
                </div>

                {canCreate && (
                    <form onSubmit={submit} className="grid max-w-xl gap-4 rounded-lg border p-4">
                        <h2 className="font-medium">Add a property</h2>
                        <Field label="Name" error={form.errors.name}>
                            <Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                        </Field>
                        <Field label="Address" error={form.errors.address}>
                            <Input value={form.data.address} onChange={(e) => form.setData('address', e.target.value)} />
                        </Field>
                        <Button type="submit" disabled={form.processing} className="w-fit">
                            Add property
                        </Button>
                    </form>
                )}
            </div>
        </AppLayout>
    );
}
