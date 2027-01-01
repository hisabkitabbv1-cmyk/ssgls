export interface PeriodValue {
  preset: string
  from?: string | null
  to?: string | null
}

export interface PeriodPreset {
  key: string
  label: string
  range?: () => { from: string, to: string }
}

export interface ResolvedPeriod {
  from: string
  to: string
}

export const dispatchPeriodPresets: PeriodPreset[] = [
  { key: 'this_month', label: 'This Month', range: () => {
    const today = new Date()
    return { from: formatDate(new Date(today.getFullYear(), today.getMonth(), 1)), to: formatDate(today) }
  } },
  { key: 'previous_month', label: 'Previous Month', range: () => {
    const today = new Date()
    return {
      from: formatDate(new Date(today.getFullYear(), today.getMonth() - 1, 1)),
      to: formatDate(new Date(today.getFullYear(), today.getMonth(), 0)),
    }
  } },
  { key: 'this_year', label: 'This year' },
  { key: 'previous_year', label: 'Previous year' },
  { key: 'last_12_months', label: 'Last 12 months', range: () => {
    const today = new Date()
    return { from: formatDate(new Date(today.getFullYear(), today.getMonth() - 11, 1)), to: formatDate(today) }
  } },
]

const STORAGE_KEY = 'invoiceshelf.lr_receipts.period'

export function dispatchPeriodValue(preset = 'this_month'): PeriodValue {
  const selected = dispatchPeriodPresets.find((candidate) => candidate.key === preset) || dispatchPeriodPresets[0]
  const range = selected.range?.()
  return { preset: selected.key, from: range?.from ?? null, to: range?.to ?? null }
}

export function readStoredPeriod(): PeriodValue | null {
  try {
    const raw = window.localStorage.getItem(STORAGE_KEY)
    if (!raw) return null
    const parsed = JSON.parse(raw) as Partial<PeriodValue> | null
    if (!parsed || typeof parsed.preset !== 'string') return null
    const from = typeof parsed.from === 'string' && parsed.from ? parsed.from : null
    const to = typeof parsed.to === 'string' && parsed.to ? parsed.to : null
    if (from && to) return { preset: parsed.preset, from, to }
    return dispatchPeriodValue(parsed.preset)
  } catch {
    return null
  }
}

export function saveStoredPeriod(value: PeriodValue): void {
  try {
    window.localStorage.setItem(STORAGE_KEY, JSON.stringify({
      preset: value.preset,
      from: value.from || null,
      to: value.to || null,
    }))
  } catch {
    // Ignore storage quota or private-mode failures.
  }
}

export function periodParams(value: PeriodValue): { previous_year?: number, from_date?: string, to_date?: string } {
  if (value.from && value.to) return { from_date: value.from, to_date: value.to }
  return value.preset === 'previous_year' ? { previous_year: 1 } : {}
}

export function periodRouteQuery(value: PeriodValue): Record<string, string | undefined> {
  return {
    period: value.preset,
    from_date: value.from || undefined,
    to_date: value.to || undefined,
  }
}

export function formatPeriodSummary(from: string, to: string): string {
  const formatter = new Intl.DateTimeFormat(undefined, { day: 'numeric', month: 'short', year: 'numeric' })
  return `${formatter.format(new Date(`${from}T00:00:00`))} – ${formatter.format(new Date(`${to}T00:00:00`))}`
}

function formatDate(value: Date): string {
  const month = String(value.getMonth() + 1).padStart(2, '0')
  const day = String(value.getDate()).padStart(2, '0')
  return `${value.getFullYear()}-${month}-${day}`
}
