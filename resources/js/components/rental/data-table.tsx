import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

export function Table({ children }: { children: ReactNode }) {
    return (
        <div className="overflow-x-auto rounded-lg border">
            <table className="w-full text-sm">{children}</table>
        </div>
    );
}

export function Th({ children, className }: { children?: ReactNode; className?: string }) {
    return <th className={cn('bg-muted/50 px-3 py-2 text-left font-medium text-muted-foreground', className)}>{children}</th>;
}

export function Td({ children, className }: { children?: ReactNode; className?: string }) {
    return <td className={cn('border-t px-3 py-2', className)}>{children}</td>;
}

export function EmptyRow({ colSpan, children }: { colSpan: number; children: ReactNode }) {
    return (
        <tr>
            <td colSpan={colSpan} className="border-t px-3 py-8 text-center text-muted-foreground">
                {children}
            </td>
        </tr>
    );
}
