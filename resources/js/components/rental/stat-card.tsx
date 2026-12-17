import { Card, CardContent } from '@/components/ui/card';

export function StatCard({ label, value, hint }: { label: string; value: string | number; hint?: string }) {
    return (
        <Card>
            <CardContent className="grid gap-1 p-4">
                <span className="text-sm text-muted-foreground">{label}</span>
                <span className="text-2xl font-semibold tabular-nums">{value}</span>
                {hint && <span className="text-xs text-muted-foreground">{hint}</span>}
            </CardContent>
        </Card>
    );
}
