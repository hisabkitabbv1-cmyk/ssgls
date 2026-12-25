export function money(minor: number | undefined, currency: string): string {
  return new Intl.NumberFormat(undefined, {
    style: 'currency',
    currency,
    maximumFractionDigits: 2,
  }).format((minor || 0) / 100)
}
