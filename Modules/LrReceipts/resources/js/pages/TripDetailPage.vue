<template>
  <div v-if="trip" class="flex min-h-full">
    <BasePage class="min-w-0">
      <BasePageHeader :title="trip.trip_number">
        <BaseBreadcrumb v-if="dispatchReturnPath" :back-to="dispatchReturnPath" back-label="Back to Trip Board">
          <BaseBreadcrumbItem title="Trip Board" :to="dispatchReturnPath" />
          <BaseBreadcrumbItem :title="trip.trip_number" />
        </BaseBreadcrumb>
        <BaseLrReturnBreadcrumb v-else :title="trip.trip_number">
          <BaseBreadcrumb>
            <BaseBreadcrumbItem title="Trips" to="/admin/modules/lr-receipts/trips" />
          </BaseBreadcrumb>
        </BaseLrReturnBreadcrumb>

        <div class="mt-2 flex flex-wrap items-center gap-1.5">
          <TransportStatusBadge kind="operation" :status="trip.status" />
        </div>

        <template v-if="!isPhone" #actions>
          <BaseButton v-if="!financeSelected && canEditTrip" variant="primary" @click="editTrip">Edit Trip</BaseButton>
          <BaseButton v-else-if="financeSelected && trip.status === 'DISPATCHED'" variant="primary" @click="openComplete">Complete Trip</BaseButton>
          <TripActionsDropdown :trip-number="trip.trip_number" :can-add-lrs="['PLANNED', 'DISPATCHED'].includes(trip.status)" :can-deliver="!!selectedCard && canDeliver(selectedCard)" :lr-pdf-url="selectedCard?.pdf_url" :invoice-pdf-url="selectedInvoice?.pdf_url" :pod-download-url="selectedCard?.pod_download_url" :finance="finance" @add-lrs="addLrsModal = true" @deliver="selectedCard && openDelivery(selectedCard)" @download="download" />
        </template>
      </BasePageHeader>

      <template v-if="isStackedView">
        <BaseCard class="mt-4">
          <h2 class="mb-4 font-semibold text-section text-heading">Transport Details</h2>
          <dl class="grid grid-cols-2 gap-4 text-sm">
            <div><dt class="text-subtle">From</dt><dd class="mt-1 font-medium text-heading">{{ mobileFrom }}</dd></div>
            <div><dt class="text-subtle">To</dt><dd class="mt-1 font-medium text-heading">{{ mobileTo }}</dd></div>
            <div class="col-span-2"><dt class="text-subtle">LR Number</dt><dd class="mt-1 font-medium text-heading">{{ mobileLrNumbers }}</dd></div>
          </dl>
        </BaseCard>

        <TripTrackingPanel
          v-if="trip.can_view_tracking"
          :trip="trip"
          :tracking="tracking"
          :loading="trackingLoading"
          :error="trackingError"
          :can-edit="canEditTrip"
          @refresh="loadTracking"
          @edit-tracking="editTracking"
        />

        <template v-if="trip.hisabkitabb_available">
          <TripFinanceActions
            :lr-number="selectedCard?.number || null"
            :unbilled-count="unbilledLrs.length"
            :can-create-invoice="canCreateInvoice"
            :can-edit-lorry="canEditLorry"
            :can-edit-lr="canEditLr"
            @create-invoice="createInvoiceReceipt"
            @edit-lorry="editLorryReceipt"
            @edit-lr="editLr"
          />

          <div class="mt-4">
            <BaseCard v-if="financeError">
              <p class="text-sm text-alert-error-text">{{ financeError }}</p>
              <BaseButton variant="white" size="sm" class="mt-3" @click="loadFinance">Retry</BaseButton>
            </BaseCard>
            <BaseCard v-else-if="financeLoading && !finance" class="flex justify-center py-12"><BaseSpinner class="size-7 text-subtle" /></BaseCard>
            <BasePdfPreview
              v-else-if="finance"
              :key="`stacked-finance-${financeRevision}`"
              :src="`/api/v1/lr-receipts/trips/${trip.id}/finance-report`"
              :title="`Trip Finance Report - ${trip.trip_number}.pdf`"
            />
          </div>
        </template>

        <p v-if="error" class="mt-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>

        <div v-if="cards.length" class="mt-4 space-y-4">
          <div v-for="card in cards" :key="`stacked-lr-${card.id}`">
            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-subtle">
              LR #{{ card.number }} · {{ card.from }} → {{ card.to }}
            </p>
            <BasePdfPreview v-if="card.pdf_url" :src="card.pdf_url" :title="`LR Receipt - ${card.number}.pdf`" />
            <BaseCard v-else><p class="text-sm text-muted">No LR Receipt PDF is available for {{ card.number }}.</p></BaseCard>
          </div>
        </div>
        <BaseCard v-else class="mt-4"><p class="text-sm text-muted">No LRs are currently assigned to this Trip.</p></BaseCard>
      </template>

      <template v-else>
        <TripTrackingPanel
          v-if="trackingSelected"
          :trip="trip"
          :tracking="tracking"
          :loading="trackingLoading"
          :error="trackingError"
          :can-edit="canEditTrip"
          @refresh="loadTracking"
          @edit-tracking="editTracking"
        />
        <BaseCard v-else-if="!financeSelected && selectedCard" class="mt-4">
          <h2 class="mb-4 font-semibold text-section text-heading">Transport Details</h2>
          <dl class="grid grid-cols-2 gap-4 text-sm md:grid-cols-4">
            <div><dt class="text-subtle">LR Number</dt><dd class="mt-1 font-medium text-heading">{{ selectedCard.number }}</dd></div>
            <div><dt class="text-subtle">Trip Number</dt><dd class="mt-1 font-medium text-heading">{{ trip.trip_number }}</dd></div>
            <div><dt class="text-subtle">Consignor</dt><dd class="mt-1 font-medium text-heading">{{ selectedCard.consignor || '-' }}</dd></div>
            <div><dt class="text-subtle">LR Date</dt><dd class="mt-1 font-medium text-heading">{{ selectedCard.date?.slice(0, 10) || '-' }}</dd></div>
            <div><dt class="text-subtle">Truck Number</dt><dd class="mt-1 font-medium text-heading">{{ trip.vehicle_registration_number || '-' }}</dd></div>
            <div><dt class="text-subtle">Consignee</dt><dd class="mt-1 font-medium text-heading">{{ selectedCard.consignee || '-' }}</dd></div>
            <div><dt class="text-subtle">From Station</dt><dd class="mt-1 font-medium text-heading">{{ selectedCard.from }}</dd></div>
            <div><dt class="text-subtle">To Station</dt><dd class="mt-1 font-medium text-heading">{{ selectedCard.to }}</dd></div>
            <div><dt class="text-subtle">Driver</dt><dd class="mt-1 font-medium text-heading">{{ trip.driver_name || '-' }}</dd></div>
          </dl>
        </BaseCard>
        <BaseCard v-else-if="!financeSelected && !trackingSelected" class="mt-4"><p class="text-sm text-muted">No LRs are currently assigned to this Trip.</p></BaseCard>

        <TripFinanceActions
          v-if="financeSelected"
          :lr-number="selectedCard?.number || null"
          :unbilled-count="unbilledLrs.length"
          :can-create-invoice="canCreateInvoice"
          :can-edit-lorry="canEditLorry"
          :can-edit-lr="canEditLr"
          @create-invoice="createInvoiceReceipt"
          @edit-lorry="editLorryReceipt"
          @edit-lr="editLr"
        />

        <p v-if="error" class="mt-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>
        <div v-if="financeSelected" class="mt-4">
          <BaseCard v-if="financeError">
            <p class="text-sm text-alert-error-text">{{ financeError }}</p>
            <BaseButton variant="white" size="sm" class="mt-3" @click="loadFinance">Retry</BaseButton>
          </BaseCard>
          <BaseCard v-else-if="financeLoading && !finance" class="flex justify-center py-12"><BaseSpinner class="size-7 text-subtle" /></BaseCard>
          <BasePdfPreview
            v-else-if="finance"
            :key="`finance-${financeRevision}`"
            :src="`/api/v1/lr-receipts/trips/${trip.id}/finance-report`"
            :title="`Trip Finance Report - ${trip.trip_number}.pdf`"
          />
          <BaseCard v-else><p class="text-sm text-muted">Financial details are not available.</p></BaseCard>
        </div>
        <div v-else-if="!trackingSelected && selectedCard" class="mt-4">
          <BasePdfPreview v-if="selectedCard.pdf_url" :key="selectedCard.id" :src="selectedCard.pdf_url" :title="`LR Receipt - ${selectedCard.number}.pdf`" />
          <BaseCard v-else><p class="text-sm text-muted">No LR Receipt PDF is available.</p></BaseCard>
        </div>
      </template>

      <BaseActionBar>
        <BaseButton v-if="canEditTrip && (isStackedView || !financeSelected)" variant="primary" class="flex-1" @click="editTrip">Edit Trip</BaseButton>
        <BaseButton v-if="trip.status === 'DISPATCHED' && (isStackedView || financeSelected)" variant="primary" class="flex-1" @click="openComplete">Complete Trip</BaseButton>
        <TripActionsDropdown :trip-number="trip.trip_number" :can-add-lrs="['PLANNED', 'DISPATCHED'].includes(trip.status)" :can-deliver="!!selectedCard && canDeliver(selectedCard)" :lr-pdf-url="selectedCard?.pdf_url" :invoice-pdf-url="selectedInvoice?.pdf_url" :pod-download-url="selectedCard?.pod_download_url" :finance="finance" @add-lrs="addLrsModal = true" @deliver="selectedCard && openDelivery(selectedCard)" @download="download" />
      </BaseActionBar>
    </BasePage>

    <TripLrList
      :trip="trip"
      :cards="cards"
      :selected-id="financeSelected || trackingSelected ? null : selectedLrId"
      :tracking="tracking"
      :tracking-available="!!trip.can_view_tracking"
      :tracking-selected="trackingSelected"
      :finance="finance"
      :finance-selected="financeSelected"
      @select="selectLr"
      @select-tracking="selectTracking"
      @select-finance="selectFinance"
    />

    <TripAddLrsModal :show="addLrsModal" :trip="trip" :client="client" @close="addLrsModal = false" @saved="afterSaved" />
    <DeliveryModal :show="deliveryModal" :leg="deliveryLeg" :client="client" @close="deliveryModal = false" @saved="afterSaved" />
    <TripBillingModal
      :show="billingModal"
      :unbilled-lrs="unbilledLrs"
      @close="billingModal = false"
      @proceed="proceedBilling"
    />
    <BaseModal :show="completeModal" closable @close="closeComplete">
      <template #header>Complete {{ trip.trip_number }}</template>
      <div class="space-y-4 p-6">
        <p class="text-sm text-muted">Complete this Trip after every active LR leg has a final delivery or exception outcome. POD and financial settlement remain independent.</p>
        <p v-if="completeError" class="rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ completeError }}</p>
        <div class="flex justify-end gap-2">
          <BaseButton variant="primary-outline" :disabled="completing" @click="closeComplete">Cancel</BaseButton>
          <BaseButton variant="primary" :loading="completing" @click="completeTrip">Complete Trip</BaseButton>
        </div>
      </div>
    </BaseModal>
  </div>
  <p v-else-if="error" class="m-6 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import type { AxiosInstance } from 'axios'
import type { Router } from 'vue-router'
import { transportApi } from '../api/transport'
import DeliveryModal from '../components/DeliveryModal.vue'
import TripAddLrsModal from '../components/TripAddLrsModal.vue'
import TripBillingModal from '../components/TripBillingModal.vue'
import TripLrList from '../components/TripLrList.vue'
import TripActionsDropdown from '../components/TripActionsDropdown.vue'
import TripFinanceActions from '../components/TripFinanceActions.vue'
import TripTrackingPanel from '../components/TripTrackingPanel.vue'
import TransportStatusBadge from '../components/TransportStatusBadge.vue'
import type { DispatchCard, JourneyLeg, Trip, TripFinance, TripStop, TripTracking } from '../types/transport'
import type { Notify } from '../support/page'
import { useBreakpoints } from '../../../../../resources/scripts/composables/use-breakpoints'
import { downloadFile } from '../support/download'
import { tripReturnQuery } from '../../../../../resources/scripts/utils/lr-return'

const props = defineProps<{ id: string | number, client: AxiosInstance, router: Router, notify: Notify }>()
const { isPhone } = useBreakpoints()
const stackedMedia = typeof window !== 'undefined' ? window.matchMedia('(max-width: 1279.98px)') : null
const isStackedView = ref(stackedMedia?.matches ?? false)
function updateStackedView(event: MediaQueryListEvent): void {
  isStackedView.value = event.matches
}
stackedMedia?.addEventListener('change', updateStackedView)
onBeforeUnmount(() => stackedMedia?.removeEventListener('change', updateStackedView))
const trip = ref<Trip | null>(null), cards = ref<DispatchCard[]>([]), error = ref('')
const addLrsModal = ref(false)
const deliveryModal = ref(false), deliveryLeg = ref<JourneyLeg>()
const billingModal = ref(false)
const completeModal = ref(false), completing = ref(false), completeError = ref('')
const finance = ref<TripFinance | null>(null), financeLoading = ref(false), financeError = ref('')
const financeRevision = ref(0)
const tracking = ref<TripTracking | null>(null), trackingLoading = ref(false), trackingError = ref('')
const downloading = ref('')
const allLegs = computed(() => trip.value?.stops.flatMap((stop) => stop.legs) || [])
const initialQuery = props.router.currentRoute.value.query
const dispatchReturnPath = computed(() => {
  if (initialQuery.from_dispatch !== '1' || typeof initialQuery.dispatch_return !== 'string') return null
  try {
    const base = 'https://transport.invalid'
    const destination = new URL(initialQuery.dispatch_return, base)
    return destination.origin === base && destination.pathname === '/admin/modules/lr-receipts/dispatch-board'
      ? `${destination.pathname}${destination.search}`
      : null
  } catch {
    return null
  }
})
const initialLrId = Number(initialQuery.lr)
const selectedLrId = ref<number | null>(Number.isInteger(initialLrId) && initialLrId > 0 ? initialLrId : null)
const financeSelected = ref(initialQuery.view === 'finance')
const trackingSelected = ref(initialQuery.view === 'tracking')
const selectedCard = computed(() => cards.value.find((card) => card.id === selectedLrId.value) || null)
const selectedInvoice = computed(() => finance.value?.lr_invoice_lines.find((line) => line.lr_id === selectedLrId.value) || null)
const unbilledLrs = computed(() => finance.value?.unbilled_lrs || [])
const canCreateInvoice = computed(() => unbilledLrs.value.length > 0 && !!finance.value?.permissions.create_invoice_receipt)
const canEditLorry = computed(() => !!finance.value?.supplier && !!finance.value.permissions.edit_lorry_receipt)
const canEditLr = computed(() => !!selectedCard.value && !!finance.value?.permissions.edit_lr_receipt)
const canEditTrip = computed(() => ['PLANNED', 'DISPATCHED'].includes(trip.value?.status || ''))
const mobileFrom = computed(() => tracking.value?.from || cards.value.find((card) => card.from)?.from || '-')
const mobileTo = computed(() => tracking.value?.to || [...cards.value].reverse().find((card) => card.to)?.to || '-')
const mobileLrNumbers = computed(() => cards.value.map((card) => card.number).join(', ') || '-')

async function load(): Promise<void> {
  try {
    const response = await transportApi.trip(props.client, Number(props.id))
    trip.value = response.data
    await loadCards()
    if (trip.value.hisabkitabb_available) await loadFinance()
    if (trip.value.can_view_tracking) await loadTracking()
    error.value = ''
  } catch (cause: any) { error.value = cause?.response?.data?.message || 'Trip could not be loaded.' }
}

async function loadCards(): Promise<void> {
  if (!trip.value) return
  cards.value = (await transportApi.tripLrs(props.client, trip.value.id)).data
  if (!cards.value.some((card) => card.id === selectedLrId.value)) selectedLrId.value = cards.value[0]?.id || null
}

async function loadFinance(): Promise<void> {
  if (!trip.value) return
  financeLoading.value = true; financeError.value = ''
  try {
    finance.value = (await transportApi.tripFinance(props.client, trip.value.id)).data
    financeRevision.value++
  }
  catch (cause: any) { financeError.value = cause?.response?.data?.message || 'Financial details could not be loaded.' }
  finally { financeLoading.value = false }
}

async function loadTracking(): Promise<void> {
  if (!trip.value) return
  trackingLoading.value = true; trackingError.value = ''
  try {
    tracking.value = (await transportApi.tripTracking(props.client, trip.value.id)).data
  } catch (cause: any) {
    trackingError.value = cause?.response?.data?.message || 'Tracking details could not be loaded.'
  } finally {
    trackingLoading.value = false
  }
}

function selectLr(id: number): void {
  selectedLrId.value = id
  financeSelected.value = false
  trackingSelected.value = false
}

function selectTracking(): void {
  if (!trip.value?.can_view_tracking) return
  trackingSelected.value = true
  financeSelected.value = false
  void loadTracking()
}

function selectFinance(): void {
  if (finance.value) {
    financeSelected.value = true
    trackingSelected.value = false
  }
}

function openTripDocument(path: string, query: Record<string, string> = {}): void {
  if (!trip.value) return

  props.router.push({
    path,
    query: {
      ...tripReturnQuery({
        id: trip.value.id,
        number: trip.value.trip_number,
        view: financeSelected.value ? 'finance' : 'lr',
        lrId: selectedLrId.value,
      }),
      ...query,
    },
  })
}

function createInvoiceReceipt(): void {
  if (!canCreateInvoice.value || unbilledLrs.value.length === 0) return

  const list = unbilledLrs.value
  const hasAmbiguous = list.some((lr) => !lr.tr_gst_payable_by && lr.consignor_id && lr.consignee_id && lr.consignor_id !== lr.consignee_id)
  const customerIds = [...new Set(list.map((lr) => lr.default_customer_id).filter((value): value is number => !!value))]

  if (!hasAmbiguous && customerIds.length === 1) {
    openTripDocument('/admin/invoice-receipts/create', {
      prefill_lrs: list.map((lr) => lr.id).join(','),
      customer_id: String(customerIds[0]),
    })
    return
  }

  billingModal.value = true
}

function proceedBilling({ customerId, lrIds }: { customerId: number, lrIds: number[] }): void {
  billingModal.value = false
  openTripDocument('/admin/invoice-receipts/create', {
    prefill_lrs: lrIds.join(','),
    customer_id: String(customerId),
  })
}

function editLorryReceipt(): void {
  if (canEditLorry.value && finance.value?.supplier) {
    openTripDocument(`/admin/lorry-receipts/${finance.value.supplier.lorry_receipt_id}/edit`)
  }
}

function editLr(): void {
  if (canEditLr.value && selectedCard.value) {
    openTripDocument(`/admin/lr-receipts/${selectedCard.value.id}/edit`)
  }
}

function editTrip(): void {
  if (trip.value && canEditTrip.value) {
    void props.router.push(`/admin/modules/lr-receipts/trips/${trip.value.id}/edit`)
  }
}

function editTracking(): void {
  if (trip.value && canEditTrip.value) {
    void props.router.push(`/admin/modules/lr-receipts/trips/${trip.value.id}/edit?step=4`)
  }
}

function openComplete(): void {
  completeError.value = ''
  completeModal.value = true
}

function closeComplete(): void {
  if (!completing.value) completeModal.value = false
}

async function completeTrip(): Promise<void> {
  if (!trip.value || trip.value.status !== 'DISPATCHED') return

  completing.value = true
  completeError.value = ''
  try {
    await transportApi.transition(props.client, trip.value.id, 'complete')
    completeModal.value = false
    props.notify('success', 'Trip marked as completed.')
    await load()
  } catch (cause: any) {
    completeError.value = cause?.response?.data?.message || 'Trip completion failed.'
  } finally {
    completing.value = false
  }
}

async function afterSaved(): Promise<void> {
  await load()
}

function stopFor(card: DispatchCard): TripStop | undefined {
  return trip.value?.stops.find((stop) => stop.legs.some((leg) => leg.id === card.current_leg_id))
}

function legFor(card: DispatchCard): JourneyLeg | undefined {
  return allLegs.value.find((leg) => leg.id === card.current_leg_id)
}

function canDeliver(card: DispatchCard): boolean {
  const leg = legFor(card), stop = stopFor(card)
  return trip.value?.status === 'DISPATCHED' && !!leg?.active && stop?.stop_type === 'DELIVERY'
}

function openDelivery(card: DispatchCard): void {
  if (!canDeliver(card)) return
  deliveryLeg.value = legFor(card); deliveryModal.value = true
}

async function download(kind: 'lr' | 'invoice' | 'lorry' | 'pod' | 'finance'): Promise<void> {
  if (!trip.value || downloading.value) return
  let path = '', filename = ''
  if (kind === 'lr' && selectedCard.value?.pdf_url) {
    path = selectedCard.value.pdf_url
    filename = `${selectedCard.value.number}.pdf`
  } else if (kind === 'invoice' && selectedInvoice.value?.pdf_url) {
    path = selectedInvoice.value.pdf_url
    filename = `${selectedInvoice.value.invoice_number}.pdf`
  } else if (kind === 'lorry' && finance.value?.supplier?.pdf_url) {
    path = finance.value.supplier.pdf_url
    filename = `${finance.value.supplier.lorry_receipt_number}.pdf`
  } else if (kind === 'pod' && selectedCard.value?.pod_download_url) {
    path = selectedCard.value.pod_download_url
    filename = `${selectedCard.value.number}-POD`
  } else if (kind === 'finance') {
    path = `/api/v1/lr-receipts/trips/${trip.value.id}/finance-report`
    filename = `${trip.value.trip_number}-finance-report.pdf`
  }
  if (!path) return
  downloading.value = kind
  try { await downloadFile(props.client, path, filename) }
  catch (cause: any) { props.notify('error', cause?.response?.data?.message || 'The document could not be downloaded.') }
  finally { downloading.value = '' }
}

onMounted(() => void load())
</script>

