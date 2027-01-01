export type TripStatus = 'PLANNED' | 'DISPATCHED' | 'COMPLETED' | 'CANCELLED'
export type LrStatus = 'BOOKED' | 'ASSIGNED' | 'IN_TRANSIT' | 'AWAITING_TRANSFER' | 'DELIVERED' | 'UNDELIVERED' | 'RETURNED' | 'CANCELLED'
export type BoardStatus = 'BOOKED' | 'IN_TRANSIT' | 'DELIVERED' | 'SETTLED'

export interface Vehicle {
  id: number
  registration_number: string
  vehicle_type: string | null
  capacity: string | null
  capacity_unit: string | null
  owner_profile_id: number | null
  owner_name?: string | null
  status: 'ACTIVE' | 'INACTIVE'
  notes: string | null
}

export interface EligibleLr {
  id: number
  number: string
  date: string
  customer_id: number
  customer: string | null
  truck_no: string | null
  consignee: string | null
  from: string
  to: string
  packages: string | number | null
  actual_weight: string | null
  charged_weight: string | null
  weight: string | null
}

export interface TripLrDetail {
  lr_id: number
  lr_number: string
  from_name: string
  to_name: string
  no_of_packages: string
  actual_weight: string
  charged_weight: string
}

export type TripLrDetailField = 'from_name' | 'to_name' | 'no_of_packages' | 'actual_weight' | 'charged_weight'

export interface DeliveryEvent {
  id: number
  outcome: string
  receiver_name: string | null
  occurred_at: string
  reason: string | null
  notes: string | null
}

export interface JourneyLeg {
  id: number
  leg_sequence: number
  status: string
  active: boolean
  assigned_at: string
  ended_at: string | null
  transfer_reason: string | null
  lr: {
    id: number
    number: string
    customer: string | null
    customer_id: number
    consignee: string | null
    from: string
    to: string
    packages: string | number | null
  }
  trip_details: TripLrDetail | null
  delivery_events: DeliveryEvent[]
}

export interface TripStop {
  id: number
  sequence: number
  stop_type: 'DELIVERY' | 'TRANSFER'
  destination_name: string
  address: string | null
  contact_name: string | null
  contact_phone: string | null
  planned_arrival_at: string | null
  arrived_at: string | null
  completed_at: string | null
  status: string
  legs: JourneyLeg[]
}

export interface Trip {
  id: number
  trip_number: string
  hisabkitabb_available: boolean
  can_view_tracking?: boolean
  status: TripStatus
  vehicle_id: number | null
  vehicle_registration_number: string | null
  vehicle_type: string | null
  driver_profile_id: number | null
  driver_name: string | null
  driver_phone: string | null
  selected_device_id: number | null
  selected_device?: { id: number, label: string, last_position_at: string | null } | null
  origin_name: string | null
  origin_address: string | null
  planned_dispatch_at: string | null
  dispatched_at: string | null
  completed_at: string | null
  cancellation_reason: string | null
  lorry_receipt_id: number | null
  lorry_receipt_number?: string | null
  transporter_document_status: string
  tracking_status?: string | null
  route?: { from: string | null, to: string | null } | null
  stops: TripStop[]
  legs_count?: number
  active_legs_count?: number
  stops_count?: number
  expenses?: Array<{ id: number, category: string, amount: number | null, expense_date: string, notes: string | null }>
}

export interface LorryPartyProfile {
  id: number
  customer_id: number | null
  type: string
  name: string
  code?: string | null
  address?: string | null
  phone?: string | null
  pan_number?: string | null
  bank_account_no?: string | null
  licence_no?: string | null
  licence_date?: string | null
  licence_issued_by?: string | null
  rto_address?: string | null
  valid_up_to?: string | null
  advice_date?: string | null
}

export interface TripLorryDetails {
  owner_profile_id: number | null
  driver_profile_id: number | null
  broker_profile_id: number | null
  paid_to_profile_id: number | null
  lorry_hire_amount: number
  advance_amount: number
  final_amount_paid?: number
}

export interface TripPayload {
  driver_profile_id?: number | null
  selected_device_id?: number | null
  origin_name?: string | null
  origin_address?: string | null
  lr_ids: number[]
  trip_details: TripLrDetail[]
  owner_profile_id: number | null
  broker_profile_id: number | null
  paid_to_profile_id: number | null
  lorry_hire_amount: number
  advance_amount: number
  final_amount_paid?: number
}

export interface DispatchCard {
  id: number
  number: string
  pdf_url: string | null
  date: string
  from: string
  to: string
  customer_id: number
  consignor: string | null
  consignee: string | null
  packages: number | null
  status: LrStatus
  board_status: BoardStatus
  stage_changed_at: string | null
  current_trip: { id: number, number: string, status: TripStatus } | null
  associated_trip: { id: number, number: string, status: TripStatus } | null
  current_leg_id: number | null
  vehicle: string | null
  driver: string | null
  next_stop: { id: number, name: string, type: string } | null
  pod_status: string | null
  pod_download_url: string | null
  billing_status: string
  billing_receipt_id: number | null
  billing_overdue: boolean
  lorry_receipt_status: string | null
  tracking_status: string | null
  follow_up: { assigned_to: number | null, due_date: string | null, resolved_at: string | null } | null
}

export interface PageMeta {
  current_page: number
  last_page: number
  total: number
  summary?: Record<string, number>
}

export interface TripFinance {
  permissions: {
    supplier: boolean
    revenue: boolean
    profit_loss: boolean
    create_invoice_receipt: boolean
    edit_lorry_receipt: boolean
    edit_lr_receipt: boolean
  }
  supplier: null | {
    lorry_receipt_id: number
    lorry_receipt_number: string
    vehicle_number: string | null
    lorry_hire: number
    advance_paid: number
    total: number
    balance_due: number
    pdf_url: string | null
  }
  invoice_receipts: Array<{
    id: number
    invoice_number: string
    customer: string | null
    total_amount: number
  }>
  lr_invoice_lines: Array<{
    lr_id: number
    invoice_id: number
    invoice_number: string
    customer: string | null
    total_amount: number
    status: string
    due_amount: number
    pdf_url: string | null
    shared_invoice: boolean
  }>
  customer_payments: Array<{
    id: number
    payment_id: number
    payment_number: string
    payment_date: string
    invoice_id: number
    invoice_number: string
    amount: number
    tds_amount: number
    other_deduction_amount: number
    total_settled: number
  }>
  profit_loss: null | {
    payment_received: number
    lorry_charges: number
    contribution: number | null
    unbilled_lr_count: number
  }
  unbilled_lrs?: Array<{
    id: number
    number: string
    from: string | null
    to: string | null
    consignor_id: number | null
    consignor_name: string | null
    consignee_id: number | null
    consignee_name: string | null
    tr_gst_payable_by: string | null
    default_customer_id: number | null
    default_customer_name: string | null
    default_role: 'CONSIGNOR' | 'CONSIGNEE'
  }>
}

export interface TripTracking {
  trip_id: number
  trip_number: string
  trip_status: TripStatus
  from: string | null
  to: string | null
  vehicle_number: string | null
  driver_name: string | null
  driver_phone: string | null
  status: string
  traccar_unavailable: boolean
  device: null | {
    id: number
    label: string
    driver_name: string | null
    driver_phone: string | null
    last_position_at: string | null
  }
  position: null | {
    id: number
    latitude: number
    longitude: number
    fix_time: string
    server_time: string
    valid: boolean
    speed_kmh: number | null
    course: number | null
    accuracy: number | null
    address: string | null
    city: string | null
    maps_url: string
  }
}

export interface TrackingDevice {
  id: number
  label: string
  driver_name: string | null
  driver_phone: string | null
  driver_profile_id?: number | null
  status: string
  last_position_at: string | null
  setup?: { server_url: string | null, device_id: string }
}