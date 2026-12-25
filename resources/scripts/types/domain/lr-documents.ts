import type { Currency } from './currency'

/**
 * The Related Documents page of one LR receipt, as the server returns it.
 * Amounts are in minor units, as stored.
 */
export interface LrRelatedPayment {
  id: number | null
  number: string | null
  date: string | null
  amount: number
}

export interface LrRelatedInvoiceReceipt {
  id: number
  number: string
  date: string
  customer: string | null
  total?: number
  due_amount?: number
  status: string
  consignment?: {
    consignment_no: string | null
    rate: number
    other_charge: number
    lr_charge: number
    dd_charge: number
    amount: number
  } | null
  payments: LrRelatedPayment[]
}

export interface LrRelatedBill {
  id: number
  number: string
  total: number
  paid: number
  due: number
}

export type LrTripAnalysisStatus = 'profit' | 'loss' | 'break_even'

export interface LrTripAnalysis {
  lr_count: number
  customer_billing: number
  supplier_cost: number
  result: number
  status: LrTripAnalysisStatus
  margin_percent: number | null
}

export interface LrRelatedLorryReceipt {
  id: number
  number: string
  date: string
  lorry_no: string | null
  hire_particulars?: {
    paid_to: string | null
    lorry_hire_amount: number
    other_charges_amount: number
    advance_payment_method: string | null
    advance_on: string | null
    advance_bank: string | null
    advance_amount: number
    balance_remaining: number
    loaded_by: string | null
  }
  final_payment_details?: {
    final_paid_to: string | null
    detention_amount: number
    extra_hire_amount: number
    final_other_amount: number
    less_advance_other_branch_amount: number
    less_deduction_claims_amount: number
    final_balance_paid_at: string | null
    final_balance_on: string | null
    final_payment_method: string | null
    final_bank: string | null
    net_amount_payable: number
    final_amount_paid: number
  }
  supplier_cost?: number
  trip_analysis?: LrTripAnalysis | null
  bill: LrRelatedBill | null
  supplier_payments: LrRelatedPayment[]
}

export interface LrRelatedPodFile {
  id: number
  name: string
  url: string
  status: 'PENDING' | 'APPROVED' | 'REJECTED'
  source: 'STAFF' | 'CUSTOMER' | 'LEGACY'
  reviewed_by: number | null
  reviewed_at: string | null
  rejection_reason: string | null
}

export type LrFollowUpContactRole = 'consignor' | 'consignee' | 'owner' | 'driver' | 'broker'

export interface LrFollowUpContact {
  role: LrFollowUpContactRole
  name: string | null
  phone: string | null
  lorry_receipt: {
    id: number
    number: string
    lorry_no: string | null
  } | null
}

export interface LrRelatedDocuments {
  lr: {
    id: number
    number: string
    date: string
    from: string | null
    to: string | null
    consignor: string | null
    consignee: string | null
    total?: number
    status: string
  }
  invoice_receipts: LrRelatedInvoiceReceipt[]
  lorry_receipts: LrRelatedLorryReceipt[]
  contacts: LrFollowUpContact[]
  pod: {
    required: boolean
    has_approved: boolean
    pending_count: number
    files: LrRelatedPodFile[]
  }
  currency: Currency | null
  dispatch: {
    timeline: Array<{
      id: number
      from_status: string | null
      to_status: string
      changed_at: string | null
      source: string | null
      actor: string | null
    }>
    follow_up: {
      id?: number
      assigned_to: number | null
      due_date: string | null
      notes: string | null
      resolved_at: string | null
    } | null
    assignees: Array<{ id: number, name: string }>
  }
  capabilities: {
    view_documents: boolean
    view_invoice_receipts: boolean
    view_lorry_receipts: boolean
    manage_dispatch: boolean
    manage_pod: boolean
    review_pod: boolean
    view_revenue: boolean
    view_costs: boolean
    view_profitability: boolean
    view_financials: boolean
  }
}
