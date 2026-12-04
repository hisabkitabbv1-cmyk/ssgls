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
  total: number
  due_amount: number
  status: string
  payments: LrRelatedPayment[]
}

export interface LrRelatedBill {
  id: number
  number: string
  total: number
  paid: number
  due: number
}

export interface LrRelatedLorryReceipt {
  id: number
  number: string
  date: string
  lorry_no: string | null
  bill: LrRelatedBill | null
  supplier_payments: LrRelatedPayment[]
}

export interface LrRelatedPodFile {
  id: number
  name: string
  url: string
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
    total: number
    status: string
  }
  invoice_receipts: LrRelatedInvoiceReceipt[]
  lorry_receipts: LrRelatedLorryReceipt[]
  pod: {
    required: boolean
    files: LrRelatedPodFile[]
  }
}
