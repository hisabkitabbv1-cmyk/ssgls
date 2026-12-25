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
