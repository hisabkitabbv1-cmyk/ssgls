// HisabKitab feature — the LR dispatch board, as the server returns it. Stages
// follow the records; nothing on the board is moved by hand.

export type LrDispatchStatus = 'BOOKED' | 'IN_TRANSIT' | 'DELIVERED' | 'SETTLED'

export type LrDispatchFlag = 'no_lorry' | 'pod_missing' | 'not_invoiced' | 'invoice_overdue' | 'owner_due'

export interface LrDispatchCard {
  id: number
  status: LrDispatchStatus
  stage_since: string | null
  days_in_stage: number
  flags: LrDispatchFlag[]
  needs_attention: boolean
  number: string
  date: string
  from: string | null
  to: string | null
  consignor: string | null
  consignor_id: number | null
  payment_mode: 'TO_PAY' | 'TO_BE_BILLED' | null
  consignee: string | null
  lorry_numbers: string[]
  billed_on: string | null
  has_pod: boolean
  pod_required: boolean
}

export interface LrDispatchColumn {
  status: LrDispatchStatus
  cards: LrDispatchCard[]
}
