/** Amounts arrive from the API in minor units (cents). */
export function formatMoney(minor: number, currency = 'USD'): string {
    return new Intl.NumberFormat(undefined, { style: 'currency', currency }).format(minor / 100);
}
