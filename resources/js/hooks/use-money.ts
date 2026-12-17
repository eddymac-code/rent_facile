import { usePage } from '@inertiajs/react';

import { formatMoney } from '@/lib/money';

interface CurrencyProps {
    currency: string;
    [key: string]: unknown;
}

export function useMoney() {
    const { currency } = usePage<CurrencyProps>().props;

    return (minor: number) => formatMoney(minor, currency);
}
