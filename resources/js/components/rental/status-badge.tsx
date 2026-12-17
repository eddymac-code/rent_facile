import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

const styles: Record<string, string> = {
    paid: 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300',
    resolved: 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300',
    occupied: 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300',
    partial: 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
    in_progress: 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
    medium: 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
    overdue: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300',
    urgent: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300',
    high: 'bg-orange-100 text-orange-800 dark:bg-orange-950 dark:text-orange-300',
    open: 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300',
    assigned: 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300',
    pending: 'bg-muted text-muted-foreground',
    vacant: 'bg-muted text-muted-foreground',
    low: 'bg-muted text-muted-foreground',
    closed: 'bg-muted text-muted-foreground',
};

export function StatusBadge({ value, label }: { value: string; label?: string }) {
    return (
        <Badge variant="outline" className={cn('border-transparent capitalize', styles[value])}>
            {label ?? value.replace('_', ' ')}
        </Badge>
    );
}
