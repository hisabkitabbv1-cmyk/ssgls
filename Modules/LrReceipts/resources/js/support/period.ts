export interface PeriodValue {
  preset: string
  from: string | null
  to: string | null
}

export interface PeriodPreset {
  key: string
  label: string
  range: () => { from: string, to: string }
}

type PeriodKey = 'today' | 'week' | 'month' | 'year'

function isoDate(date: Date): string {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
}

export function periodRange(preset: PeriodKey): { from: string, to: string } {
  const now = new Date()
  let from = new Date(now.getFullYear(), now.getMonth(), now.getDate())
  let to = new Date(from)

  if (preset === 'week') {
    from.setDate(from.getDate() - ((from.getDay() + 6) % 7))
    to = new Date(from)
    to.setDate(to.getDate() + 6)
  } else if (preset === 'month') {
    from = new Date(now.getFullYear(), now.getMonth(), 1)
    to = new Date(now.getFullYear(), now.getMonth() + 1, 0)
  } else if (preset === 'year') {
    from = new Date(now.getFullYear(), 0, 1)
    to = new Date(now.getFullYear(), 11, 31)
  }

  return { from: isoDate(from), to: isoDate(to) }
}

export function periodPresets(t: (key: string) => string): PeriodPreset[] {
  return (['today', 'week', 'month', 'year'] as const).map(key => ({
    key,
    label: t(`lr_dispatch.periods.${key}`),
    range: () => periodRange(key),
  }))
}
