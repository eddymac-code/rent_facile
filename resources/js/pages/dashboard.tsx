import { Head, Link } from '@inertiajs/react';

import { StatCard } from '@/components/rental/stat-card';
import { buttonVariants } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useMoney } from '@/hooks/use-money';

interface StaffProps {
    role: 'owner' | 'manager';
    stats: {
        properties: number;
        units: number;
        occupied: number;
        vacant: number;
        open_tickets: number;
        outstanding: number;
        collected_this_month: number;
    };
}

interface TenantProps {
    role: 'tenant';
    lease: { unit: string; property: string; rent_amount: number; payment_reference: string; balance: number } | null;
}

export default function Dashboard(props: StaffProps | TenantProps) {
    const money = useMoney();

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex flex-col gap-6 p-4">
                {props.role === 'tenant' ? (
                    props.lease ? (
                        <>
                            <div className="grid gap-4 sm:grid-cols-3">
                                <StatCard label="Your home" value={props.lease.unit} hint={props.lease.property} />
                                <StatCard label="Monthly rent" value={money(props.lease.rent_amount)} />
                                <StatCard
                                    label="Balance owing"
                                    value={money(props.lease.balance)}
                                    hint={props.lease.balance > 0 ? 'Includes rent, water and other charges' : 'You are all paid up'}
                                />
                            </div>
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">How to pay</CardTitle>
                                </CardHeader>
                                <CardContent className="grid gap-1 text-sm">
                                    <p>Use this reference on every payment so it reaches your account:</p>
                                    <p className="font-mono text-lg font-semibold">{props.lease.payment_reference}</p>
                                </CardContent>
                            </Card>
                        </>
                    ) : (
                        <p className="text-muted-foreground">You don't have an active lease yet. Your landlord will add you to a unit.</p>
                    )
                ) : (
                    <>
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <StatCard label="Units occupied" value={`${props.stats.occupied} / ${props.stats.units}`} hint={`${props.stats.vacant} vacant`} />
                            <StatCard label="Collected this month" value={money(props.stats.collected_this_month)} />
                            <StatCard label="Outstanding balance" value={money(props.stats.outstanding)} />
                            <StatCard label="Open tickets" value={props.stats.open_tickets} />
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Link href="/payments" className={buttonVariants({ variant: 'outline' })}>Record a payment</Link>
                            <Link href="/reports/monthly" className={buttonVariants({ variant: 'outline' })}>Monthly report</Link>
                            <Link href="/leases/create" className={buttonVariants({ variant: 'outline' })}>New lease</Link>
                        </div>
                    </>
                )}
            </div>
        </>
    );
}
