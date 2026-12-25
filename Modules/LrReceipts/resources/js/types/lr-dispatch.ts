// Stages follow records; the board never mutates them by hand.
import type { LrRelatedDocuments } from './lr-documents'

export type LrDispatchStatus = 'BOOKED' | 'IN_TRANSIT' | 'DELIVERED' | 'SETTLED'
export type LrDispatchFlag = 'no_lorry' | 'pod_missing' | 'pod_review' | 'not_invoiced' | 'invoice_overdue' | 'owner_due' | 'owner_bill_missing' | 'follow_up_overdue'
export type LrNextAction = 'assign_lorry' | 'upload_pod' | 'create_receipt' | 'customer_payment' | 'review_owner_bill' | 'owner_payment' | 'view_chain'

export interface LrFollowUp {
  id?: number
  assigned_to: number | null
  due_date: string | null
  notes: string | null
  resolved_at: string | null
  formatted_due_date?: string | null
}

export interface LrDispatchCard {
  id: number
  status: LrDispatchStatus
  stage_since: string | null
  days_in_stage: number
  flags: LrDispatchFlag[]
  needs_attention: boolean
  number: string
  date: string
  formatted_date: string
  from: string | null
  to: string | null
  consignor: string | null
  consignor_id: number | null
  payment_mode: 'TO_PAY' | 'TO_BE_BILLED' | null
  consignee: string | null
  lorry_numbers: string[]
  billed_on: string | null
  has_pod: boolean
  pod_pending: boolean
  pod_status: 'MISSING' | 'PENDING' | 'APPROVED'
  pod_required: boolean
  recognized_revenue?: number
  unbilled_forecast?: number
  customer_due?: number
  customer_overdue?: number
  owner_cost?: number
  owner_due?: number
  contribution?: number
  owner_bill_missing: boolean
  follow_up: LrFollowUp | null
  next_action: LrNextAction
  invoice_receipt_id: number | null
  lorry_id: number | null
  lorry_ids: number[]
  owner_bill_id: number | null
  links: Partial<Record<'related' | 'edit_lr' | 'create_lorry' | 'create_receipt' | 'receipt' | 'lorry' | 'owner_bill' | 'customer_payment' | 'owner_payment', string>>
}

export interface LrDispatchColumn { status: LrDispatchStatus, cards: LrDispatchCard[] }

export interface LrDispatchSummary {
  attention_sla_days: number
  settled_window_days: number
  total_lrs: number
  booked: number
  in_transit: number
  delivered: number
  settled: number
  attention: number
  pod_missing: number
  pod_review: number
  not_invoiced: number
  unbilled_forecast?: number
  recognized_revenue?: number
  customer_due?: number
  customer_overdue?: number
  owner_due?: number
  contribution?: number
}

export interface LrTrip {
  id: number
  number: string
  date: string
  formatted_date: string
  lorry_no: string | null
  driver: string | null
  owner: string | null
  status: LrDispatchStatus
  lr_count: number
  pod_count: number
  pod_pending_count: number
  attention: number
  recognized_revenue?: number
  owner_cost?: number
  customer_due?: number
  owner_due?: number
  contribution?: number
  lrs: Array<Pick<LrDispatchCard, 'id' | 'number' | 'from' | 'to' | 'has_pod' | 'pod_pending' | 'status'>>
  view_url: string
}

export interface LrLane {
  lane: string
  lr_count: number
  recognized_revenue: number
  owner_cost: number
  customer_due: number
  owner_due: number
  contribution: number
}

export interface LrWorkspaceCapabilities {
  view_financials?: boolean
  view_revenue?: boolean
  view_costs?: boolean
  view_profitability?: boolean
  manage_dispatch: boolean
  view_tracking?: boolean
  manage_pod?: boolean
  review_pod?: boolean
  view_documents: boolean
  view_invoice_receipts?: boolean
  view_lorry_receipts?: boolean
  create_documents: boolean
  create_invoice_receipts?: boolean
  create_lorry_receipts?: boolean
  edit_documents: boolean
  view_bills: boolean
  record_customer_payments: boolean
  record_owner_payments: boolean
}

export interface LrWorkspace {
  columns: LrDispatchColumn[]
  summary: LrDispatchSummary
  trips: LrTrip[]
  period: { from: string | null, to: string | null }
  currency: string
  capabilities: LrWorkspaceCapabilities
}

export interface LrTimelineEvent {
  id: number
  from_status: LrDispatchStatus | null
  to_status: LrDispatchStatus
  changed_at: string | null
  source: string | null
  actor: string | null
}

export interface LrWorkspaceDetail {
  card: LrDispatchCard
  chain: LrRelatedDocuments
  timeline: LrTimelineEvent[]
  follow_up: LrFollowUp | null
  assignees: Array<{ id: number, name: string }>
}
