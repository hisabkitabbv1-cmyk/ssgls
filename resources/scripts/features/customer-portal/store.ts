import { defineStore } from 'pinia'
import { client } from '@/scripts/api/client'
import type { Invoice } from '@/scripts/types/domain/invoice'
import type { Estimate, EstimateStatus } from '@/scripts/types/domain/estimate'
import type { Payment, PaymentMethod } from '@/scripts/types/domain/payment'
import type { Currency } from '@/scripts/types/domain/currency'
import type { Customer, Country } from '@/scripts/types/domain/customer'

// ----------------------------------------------------------------
// Types
// ----------------------------------------------------------------

export interface CustomerPortalMenuItem {
  title: string
  link: string
  icon?: string
  name?: string
}

export interface CustomerUserForm {
  avatar: string | number | null
  name: string
  email: string
  phone: string
  password: string
  confirm_password: string
  company: string
  billing: CustomerAddress
  shipping: CustomerAddress
}

export interface CustomerAddress {
  name: string | null
  address_street_1: string | null
  address_street_2: string | null
  city: string | null
  state: string | null
  country_id: number | null
  zip: string | null
  phone: string | null
  type: string
}

export interface CustomerPortalChartData {
  months: string[]
  invoiceTotals: number[]
  salesTotal: number
  period: {
    from: string
    to: string
    granularity: 'day' | 'month'
  }
}

export interface DashboardPeriodParams {
  previous_year?: number
  from_date?: string
  to_date?: string
}

export interface DashboardData {
  chartData: CustomerPortalChartData
  recentInvoices: Invoice[]
  recentLrReceipts: LrReceipt[]
  recentEstimates: Estimate[]
  invoiceCount: number
  dueInvoiceCount: number
  estimateCount: number
  lrReceiptCount: number
  paymentCount: number
  totalDueAmount: number
}

export type CustomerShipmentTrackingStatus =
  | 'LIVE'
  | 'DELAYED'
  | 'STALE'
  | 'OFFLINE'
  | 'WAITING'
  | 'UNTRACKED'

export interface CustomerShipmentPosition {
  latitude: number
  longitude: number
  fix_time: string
  server_time: string
  accuracy: number | null
  address: string | null
}

export interface CustomerShipment {
  lr_id: number
  lr_number: string
  route_from: string | null
  route_to: string | null
  vehicle_number: string | null
  dispatch_status: 'IN_TRANSIT'
  tracking_status: CustomerShipmentTrackingStatus
  position: CustomerShipmentPosition | null
}

export interface CustomerShipmentTracking {
  shipments: CustomerShipment[]
  refresh_seconds: number
  server_time: string
}

export interface LrPodFile {
  id: number
  name: string
  url: string
  status: 'PENDING' | 'APPROVED' | 'REJECTED'
  rejection_reason: string | null
}

export interface LrReceipt extends Invoice {
  tr_truck_no?: string | null
  tr_from_name?: string | null
  tr_to_name?: string | null
  tr_consignor?: string | null
  tr_consignee?: string | null
  tr_eway_bill_no?: string | null
  tr_delivery_at?: string | null
  has_pod?: boolean
  has_pending_pod?: boolean
  pod_files?: LrPodFile[]
}

export interface CustomerLoginData {
  login: string
  password: string
  device_name: string
  company: string
}

export interface PaginatedListParams {
  page?: number
  limit?: number | string
  orderByField?: string
  orderBy?: string
  [key: string]: unknown
}

export interface PaginatedResponse<T> {
  data: T[]
  meta: {
    last_page: number
    total: number
    [key: string]: unknown
  }
}

export interface CustomerPortalBootstrapMeta {
  menu: CustomerPortalMenuItem[]
  modules: string[]
  transport_mode?: boolean
  current_customer_currency?: Currency | null
  current_company_currency?: Currency | null
  current_company_language?: string
}

export interface CustomerPortalBootstrapResponse {
  data: Customer
  meta: CustomerPortalBootstrapMeta
}

export interface CustomerPortalLoginResponse {
  success: boolean
}

export interface CustomerPortalForgotPasswordResponse {
  message: string
  data: string
}

export interface CustomerPortalResetPasswordResponse {
  message: string
}

// ----------------------------------------------------------------
// Address stub
// ----------------------------------------------------------------

function createAddressStub(type: string = 'billing'): CustomerAddress {
  return {
    name: null,
    address_street_1: null,
    address_street_2: null,
    city: null,
    state: null,
    country_id: null,
    zip: null,
    phone: null,
    type,
  }
}

function createUserFormStub(): CustomerUserForm {
  return {
    avatar: null,
    name: '',
    email: '',
    phone: '',
    password: '',
    confirm_password: '',
    company: '',
    billing: createAddressStub('billing'),
    shipping: createAddressStub('shipping'),
  }
}

function createLoginDataStub(company: string = ''): CustomerLoginData {
  return {
    login: '',
    password: '',
    device_name: 'customer-portal-web',
    company,
  }
}

function normalizeAddress(
  address: Customer['billing'] | Customer['shipping'] | undefined,
  type: CustomerAddress['type'],
): CustomerAddress {
  return {
    name: address?.name ?? null,
    address_street_1: address?.address_street_1 ?? null,
    address_street_2: address?.address_street_2 ?? null,
    city: address?.city ?? null,
    state: address?.state ?? null,
    country_id: address?.country_id ?? null,
    zip: address?.zip ?? null,
    phone: address?.phone ?? null,
    type,
  }
}

function hydrateUserForm(customer: Customer): CustomerUserForm {
  return {
    avatar: customer.avatar ?? null,
    name: customer.name,
    email: customer.email ?? '',
    phone: customer.phone ?? '',
    password: '',
    confirm_password: '',
    company: customer.company_name ?? customer.company?.name ?? '',
    billing: normalizeAddress(customer.billing, 'billing'),
    shipping: normalizeAddress(customer.shipping, 'shipping'),
  }
}

interface ResourceResponse<T> {
  data: T
}

// ----------------------------------------------------------------
// Helper to build customer API base URL
// ----------------------------------------------------------------

function customerApi(slug: string, path: string = ''): string {
  return `/api/v1/${slug}/customer${path}`
}

// ----------------------------------------------------------------
// Store
// ----------------------------------------------------------------

export interface CustomerPortalState {
  // Global
  companySlug: string
  isAppLoaded: boolean
  currentCompanyLanguage: string | null
  currency: Currency | null
  countries: Country[]
  currentUser: Customer | null
  mainMenu: CustomerPortalMenuItem[]
  enabledModules: string[]
  transportMode: boolean
  getDashboardDataLoaded: boolean

  // User form
  userForm: CustomerUserForm

  // Dashboard
  chartData: Partial<CustomerPortalChartData>
  recentInvoices: Invoice[]
  recentLrReceipts: LrReceipt[]
  recentEstimates: Estimate[]
  invoiceCount: number
  dueInvoiceCount: number
  estimateCount: number
  lrReceiptCount: number
  paymentCount: number
  totalDueAmount: number

  // Invoices
  invoices: Invoice[]
  totalInvoices: number
  selectedViewInvoice: Invoice | null

  // LR Receipts (Transport companies)
  lrReceipts: LrReceipt[]
  totalLrReceipts: number
  selectedViewLrReceipt: LrReceipt | null

  // Estimates
  estimates: Estimate[]
  totalEstimates: number
  selectedViewEstimate: Estimate | null

  // Payments
  payments: Payment[]
  totalPayments: number
  selectedViewPayment: Payment | null

  // Auth
  loginData: CustomerLoginData
}

export const useCustomerPortalStore = defineStore('customerPortal', {
  state: (): CustomerPortalState => ({
    companySlug: '',
    isAppLoaded: false,
    currentCompanyLanguage: null,
    currency: null,
    countries: [],
    currentUser: null,
    mainMenu: [],
    enabledModules: [],
    transportMode: false,
    getDashboardDataLoaded: false,

    userForm: createUserFormStub(),

    recentInvoices: [],
    recentLrReceipts: [],
    recentEstimates: [],
    chartData: {},
    invoiceCount: 0,
    dueInvoiceCount: 0,
    estimateCount: 0,
    lrReceiptCount: 0,
    paymentCount: 0,
    totalDueAmount: 0,

    invoices: [],
    totalInvoices: 0,
    selectedViewInvoice: null,

    lrReceipts: [],
    totalLrReceipts: 0,
    selectedViewLrReceipt: null,

    estimates: [],
    totalEstimates: 0,
    selectedViewEstimate: null,

    payments: [],
    totalPayments: 0,
    selectedViewPayment: null,

    loginData: createLoginDataStub(),
  }),

  actions: {
    // ---- Bootstrap ----

    resetState(companySlug: string = ''): void {
      this.$reset()
      this.companySlug = companySlug
      this.loginData = createLoginDataStub(companySlug)
    },

    async bootstrap(slug: string): Promise<CustomerPortalBootstrapResponse> {
      this.resetState(slug)

      const { data } = await client.get<CustomerPortalBootstrapResponse>(
        customerApi(slug, '/bootstrap'),
      )

      this.currentUser = data.data
      this.mainMenu = data.meta.menu ?? []
      this.currency = data.data.currency ?? data.meta.current_customer_currency ?? data.meta.current_company_currency ?? null
      this.enabledModules = data.meta.modules ?? []
      this.transportMode = data.meta.transport_mode ?? this.enabledModules.includes('LrReceipts')
      this.currentCompanyLanguage = data.meta.current_company_language ?? 'en'
      this.userForm = hydrateUserForm(data.data)
      this.isAppLoaded = true

      await window.loadLanguage?.(this.currentCompanyLanguage)

      return data
    },

    async fetchCountries(): Promise<Country[]> {
      if (this.countries.length) {
        return this.countries
      }

      const { data } = await client.get<ResourceResponse<Country[]>>(
        customerApi(this.companySlug, '/countries'),
      )
      this.countries = data.data
      return this.countries
    },

    // ---- Dashboard ----

    async loadDashboard(params: DashboardPeriodParams = {}): Promise<void> {
      try {
        const { data } = await client.get(
          customerApi(this.companySlug, '/dashboard'),
          { params },
        )
        this.chartData = data.chartData
        this.totalDueAmount = data.due_amount
        this.estimateCount = data.estimate_count
        this.invoiceCount = data.invoice_count
        this.dueInvoiceCount = data.due_invoice_count ?? 0
        this.lrReceiptCount = data.lr_receipt_count ?? 0
        this.paymentCount = data.payment_count
        this.recentInvoices = data.recentInvoices
        this.recentLrReceipts = data.recentLrReceipts ?? []
        this.recentEstimates = data.recentEstimates
      } finally {
        this.getDashboardDataLoaded = true
      }
    },

    // ---- Invoices ----

    async fetchInvoices(
      params: PaginatedListParams,
    ): Promise<{ data: PaginatedResponse<Invoice> }> {
      const { data } = await client.get(
        customerApi(this.companySlug, '/invoices'),
        { params },
      )
      this.invoices = data.data
      if (data.meta?.invoiceTotalCount !== undefined) {
        this.totalInvoices = data.meta.invoiceTotalCount
      }
      return { data }
    },

    async fetchViewInvoice(id: number | string): Promise<{ data: { data: Invoice } }> {
      const { data } = await client.get(
        customerApi(this.companySlug, `/invoices/${id}`),
      )
      this.selectedViewInvoice = data.data
      return { data }
    },

    async searchInvoices(
      params: PaginatedListParams,
    ): Promise<Invoice[]> {
      const { data } = await client.get(
        customerApi(this.companySlug, '/invoices'),
        { params },
      )
      this.invoices = data.data ?? data
      return this.invoices
    },

    // ---- LR Receipts ----

    async fetchShipmentTracking(): Promise<CustomerShipmentTracking> {
      const { data } = await client.get<ResourceResponse<CustomerShipmentTracking>>(
        customerApi(this.companySlug, '/lr-receipts/tracking'),
      )
      return data.data
    },

    async fetchLrReceipts(
      params: PaginatedListParams,
    ): Promise<{ data: PaginatedResponse<LrReceipt> }> {
      const { data } = await client.get(
        customerApi(this.companySlug, '/lr-receipts'),
        { params },
      )
      this.lrReceipts = data.data
      if (data.meta?.lrReceiptTotalCount !== undefined) {
        this.totalLrReceipts = data.meta.lrReceiptTotalCount
      }
      return { data }
    },

    async fetchViewLrReceipt(id: number | string): Promise<{ data: { data: LrReceipt } }> {
      const { data } = await client.get(
        customerApi(this.companySlug, `/lr-receipts/${id}`),
      )
      this.selectedViewLrReceipt = data.data
      return { data }
    },

    async uploadLrPod(id: number | string, file: File): Promise<void> {
      const form = new FormData()
      form.append('file', file)
      await client.post(
        customerApi(this.companySlug, `/lr-receipts/${id}/pod`),
        form,
        { headers: { 'Content-Type': 'multipart/form-data' } },
      )
      await this.fetchViewLrReceipt(id)
    },

    async searchLrReceipts(params: PaginatedListParams): Promise<LrReceipt[]> {
      const { data } = await client.get(
        customerApi(this.companySlug, '/lr-receipts'),
        { params },
      )
      this.lrReceipts = data.data ?? data
      return this.lrReceipts
    },

    // ---- Estimates ----

    async fetchEstimates(
      params: PaginatedListParams,
    ): Promise<{ data: PaginatedResponse<Estimate> }> {
      const { data } = await client.get(
        customerApi(this.companySlug, '/estimates'),
        { params },
      )
      this.estimates = data.data
      if (data.meta?.estimateTotalCount !== undefined) {
        this.totalEstimates = data.meta.estimateTotalCount
      }
      return { data }
    },

    async fetchViewEstimate(id: number | string): Promise<{ data: { data: Estimate } }> {
      const { data } = await client.get(
        customerApi(this.companySlug, `/estimates/${id}`),
      )
      this.selectedViewEstimate = data.data
      return { data }
    },

    async searchEstimates(
      params: PaginatedListParams,
    ): Promise<Estimate[]> {
      const { data } = await client.get(
        customerApi(this.companySlug, '/estimates'),
        { params },
      )
      this.estimates = data.data ?? data
      return this.estimates
    },

    async updateEstimateStatus(
      id: number | string,
      status: EstimateStatus,
    ): Promise<void> {
      await client.post(
        customerApi(this.companySlug, `/estimate/${id}/status`),
        { status },
      )
      const pos = this.estimates.findIndex((e) => e.id === Number(id))
      if (pos !== -1) {
        this.estimates[pos].status = status
      }
    },

    // ---- Payments ----

    async fetchPayments(
      params: PaginatedListParams,
    ): Promise<{ data: PaginatedResponse<Payment> }> {
      const { data } = await client.get(
        customerApi(this.companySlug, '/payments'),
        { params },
      )
      this.payments = data.data
      if (data.meta?.paymentTotalCount !== undefined) {
        this.totalPayments = data.meta.paymentTotalCount
      }
      return { data }
    },

    async fetchViewPayment(id: number | string): Promise<{ data: { data: Payment } }> {
      const { data } = await client.get(
        customerApi(this.companySlug, `/payments/${id}`),
      )
      this.selectedViewPayment = data.data
      return { data }
    },

    async searchPayments(
      params: PaginatedListParams,
    ): Promise<Payment[]> {
      const { data } = await client.get(
        customerApi(this.companySlug, '/payments'),
        { params },
      )
      this.payments = data.data ?? data
      return this.payments
    },

    async fetchPaymentModes(search: string): Promise<PaymentMethod[]> {
      const { data } = await client.get(
        customerApi(this.companySlug, '/payment-method'),
        { params: search ? { search } : {} },
      )
      return data.data
    },

    // ---- User / Settings ----

    async fetchCurrentUser(): Promise<void> {
      const { data } = await client.get<ResourceResponse<Customer>>(
        customerApi(this.companySlug, '/me'),
      )
      this.currentUser = data.data
      this.userForm = hydrateUserForm(data.data)
    },

    async updateCurrentUser(formData: FormData): Promise<{ data: ResourceResponse<Customer> }> {
      const { data } = await client.post<ResourceResponse<Customer>>(
        customerApi(this.companySlug, '/profile'),
        formData,
      )
      this.currentUser = data.data
      this.userForm = hydrateUserForm(data.data)
      return { data }
    },

    copyBillingToShipping(): void {
      this.userForm.shipping = {
        ...this.userForm.billing,
        type: 'shipping',
      }
    },

    // ---- Auth ----

    async login(loginData: CustomerLoginData): Promise<CustomerPortalLoginResponse> {
      await client.get('/sanctum/csrf-cookie')
      const { data } = await client.post<CustomerPortalLoginResponse>(
        `/${loginData.company}/customer/login`,
        loginData,
      )
      this.loginData.login = ''
      this.loginData.password = ''
      this.loginData.company = loginData.company
      return data
    },

    async forgotPassword(payload: {
      email: string
      company: string
    }): Promise<CustomerPortalForgotPasswordResponse> {
      const { data } = await client.post<CustomerPortalForgotPasswordResponse>(
        `/api/v1/${payload.company}/customer/auth/password/email`,
        payload,
      )
      return data
    },

    async resetPassword(
      payload: { email: string; password: string; password_confirmation: string; token: string },
      company: string,
    ): Promise<CustomerPortalResetPasswordResponse> {
      const { data } = await client.post<CustomerPortalResetPasswordResponse>(
        `/api/v1/${company}/customer/auth/reset/password`,
        payload,
      )
      return data
    },

    async logout(): Promise<void> {
      const companySlug = this.companySlug

      try {
        await client.post(`/${companySlug}/customer/logout`)
      } finally {
        this.resetState(companySlug)
      }
    },
  },
})

export type CustomerPortalStore = ReturnType<typeof useCustomerPortalStore>
