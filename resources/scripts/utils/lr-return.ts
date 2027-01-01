import type { LocationQuery, LocationQueryRaw } from 'vue-router'

/**
 * The LR a document was opened from, carried in the link's query so the
 * destination page can offer a way back to that LR's Related Documents page.
 */
export interface LrReturnContext {
  id: number
  number: string
}

/** The query a chain link carries, so the destination knows where it came from. */
export function lrReturnQuery(lr: LrReturnContext): LocationQueryRaw {
  return { from_lr: String(lr.id), from_lr_number: lr.number }
}

/** The LR context read from a destination page's query, or null when absent or invalid. */
export function readLrReturn(query: LocationQuery): LrReturnContext | null {
  const id = Number(query.from_lr)
  const number = typeof query.from_lr_number === 'string' ? query.from_lr_number.trim() : ''

  if (!Number.isInteger(id) || id <= 0 || number === '') {
    return null
  }

  return { id, number }
}

/** Where an LR's Related Documents page lives. */
export function lrRelatedDocumentsPath(id: number): string {
  return `/admin/modules/lr-receipts/dispatch-board/${id}/related-documents`
}

/** The Trip workspace a receipt or payment was opened from. */
export interface TripReturnContext {
  id: number
  number: string
  view?: 'lr' | 'finance'
  lrId?: number | null
}

/** Carry the Trip workspace selection through receipt and payment links. */
export function tripReturnQuery(trip: TripReturnContext): LocationQueryRaw {
  return {
    from_trip: String(trip.id),
    from_trip_number: trip.number,
    from_trip_view: trip.view || 'lr',
    from_trip_lr: trip.lrId ? String(trip.lrId) : undefined,
  }
}

/** Read and validate a Trip return context from a destination page. */
export function readTripReturn(query: LocationQuery): TripReturnContext | null {
  const id = Number(query.from_trip)
  const number = typeof query.from_trip_number === 'string' ? query.from_trip_number.trim() : ''
  const lrId = Number(query.from_trip_lr)

  if (!Number.isInteger(id) || id <= 0 || number === '') {
    return null
  }

  return {
    id,
    number,
    view: query.from_trip_view === 'finance' ? 'finance' : 'lr',
    lrId: Number.isInteger(lrId) && lrId > 0 ? lrId : null,
  }
}

/** Where the originating Trip workspace lives, including its selected view/LR. */
export function tripDetailPath(trip: TripReturnContext): string {
  const query = new URLSearchParams()

  if (trip.view === 'finance') query.set('view', 'finance')
  if (trip.lrId) query.set('lr', String(trip.lrId))

  const suffix = query.toString()

  return `/admin/modules/lr-receipts/trips/${trip.id}${suffix ? `?${suffix}` : ''}`
}
