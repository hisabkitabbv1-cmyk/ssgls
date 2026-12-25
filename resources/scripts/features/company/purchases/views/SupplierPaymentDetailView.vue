<template>
  <!-- Hisabkitabb feature v1 changes — a dedicated supplier-payment detail
       page with the payments list beside it, mirroring the two-pane behaviour
       of the Sales payments page. The generic PurchaseDetailView keeps
       serving the other purchase kinds. -->
  <div class="flex min-h-full">
    <BasePage class="min-w-0">
      <BasePageHeader
        :help="$t(helpKey)"
        phone-actions="bar"
        :title="record?.number || $t('purchases.supplier-payments')"
        :subtitle="record?.supplier?.name || ''"
      >
        <BaseLrReturnBreadcrumb :title="record?.number || ''">
          <PurchaseBreadcrumb kind="supplier-payments" :title="record?.number" />
        </BaseLrReturnBreadcrumb>

        <template v-if="record && !loading" #actions>
          <!-- Hisabkitabb feature v1 changes — send the receipt, the way the
               sales payment page does. -->
          <BaseButton
            v-if="canSend && record.status === 'OPEN'"
            :content-loading="loading"
            variant="primary"
            @click="onPaymentSend"
          >
            <template #left="slotProps">
              <BaseIcon name="PaperAirplaneIcon" :class="slotProps.class" />
            </template>
            {{ $t('payments.send_payment_receipt') }}
          </BaseButton>

          <BaseButton
            v-if="canAllocate && record.status === 'OPEN'"
            :content-loading="loading"
            @click="editingAllocations = !editingAllocations"
            >{{ $t('purchases.manage_allocations') }}</BaseButton
          >

          <BaseDropdown
            v-if="hasSecondaryActions"
            position="bottom-end"
            width-class="w-56"
          >
            <template #activator
              ><span
                class="inline-flex h-11 items-center justify-center gap-2 rounded-lg border border-line-default bg-surface px-3 text-sm font-medium text-body hover:bg-hover md:h-9"
                ><BaseIcon
                  name="EllipsisHorizontalIcon"
                  class="h-5 w-5"
                /><span>{{ $t('navigation.more') }}</span></span
            ></template
            >
            <BaseDropdownItem
              v-if="canEdit && record.status === 'OPEN'"
              :to="`/admin/supplier-payments/${id}/edit`"
              ><BaseIcon
                name="PencilSquareIcon"
                class="me-3 h-5 w-5 text-muted"
              />{{ $t('purchases.edit') }}</BaseDropdownItem
            >
            <BaseDropdownItem
              v-if="refundable"
              :to="{
                path: '/admin/supplier-refunds/create',
                query: { payment_id: id },
              }"
              >{{ $t('purchases.new_refund') }}</BaseDropdownItem
            >
            <!-- Hisabkitabb feature v1 changes — remove a payment outright. -->
            <BaseDropdownItem
              v-if="canDelete && record.status === 'OPEN'"
              @click="removePayment"
              ><BaseIcon name="TrashIcon" class="me-3 h-5 w-5 text-danger" />
                {{ $t('general.delete') }}</BaseDropdownItem
            >
            <BaseDropdownItem
              v-if="canVoid && record.status !== 'VOID'"
              @click="showVoid = !showVoid"
              ><BaseIcon name="XCircleIcon" class="me-3 h-5 w-5 text-danger" />{{
                $t('purchases.void')
              }}</BaseDropdownItem
            >
          </BaseDropdown>
        </template>
      </BasePageHeader>

      <p v-if="error" role="alert" class="text-sm text-danger">{{ error }}</p>

      <BaseContentPlaceholders v-if="loading"
        ><BaseContentPlaceholdersBox :rounded="true" class="h-48 w-full"
      /></BaseContentPlaceholders>

      <template v-else-if="record">
        <BaseCard v-if="showVoid" container-class="p-4 md:p-5">
          <form class="space-y-4" @submit.prevent="act('void')">
            <p class="text-sm text-body">{{ $t('purchases.void_help') }}</p>
            <BaseInputGroup :label="$t('purchases.void_reason')" required
              ><BaseTextarea v-model="voidReason" required maxlength="2000"
            /></BaseInputGroup>
            <div class="flex gap-3">
              <BaseButton type="submit" :disabled="busy" :loading="busy">{{
                $t('purchases.confirm_void')
              }}</BaseButton
              ><BaseButton variant="white" @click="showVoid = false">{{
                $t('general.cancel')
              }}</BaseButton>
            </div>
          </form>
        </BaseCard>

        <!-- What the payment says, without opening the bills -->
        <BaseStatStrip :columns="allocatedBills.length ? 5 : 4">
          <BaseStat :label="$t('purchases.amount')" emphasis
            ><BaseFormatMoney
              :amount="record.amount || 0"
              :currency="record.currency"
          /></BaseStat>
          <BaseStat :label="$t('purchases.payment_date')">
            {{ record.payment_date }}
          </BaseStat>
          <BaseStat :label="$t('purchases.payment_method')">
            {{ paymentMethodName || '-' }}
          </BaseStat>
          <BaseStat v-if="allocatedBills.length" :label="$t('purchases.bills')">
            <template v-for="(bill, index) in allocatedBills" :key="bill.id">
              <span v-if="index > 0">, </span>
              <router-link
                :to="`/admin/bills/${bill.id}/view`"
                class="hover:text-primary-600"
              >
                {{ bill.number }}
              </router-link>
            </template>
          </BaseStat>
          <BaseStat :label="$t('purchases.supplier')" :wide="!allocatedBills.length">
            <router-link
              v-if="record.supplier?.id"
              :to="`/admin/suppliers/${record.supplier.id}/view`"
              class="hover:text-primary-600"
            >
              {{ record.supplier.name }}
            </router-link>
            <template v-else>-</template>
          </BaseStat>
        </BaseStatStrip>

        <div class="grid items-start gap-5 xl:grid-cols-3">
          <div class="space-y-5 xl:col-span-2">
            <div
              class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1"
            >
              <h2 class="font-semibold text-section text-heading">
                {{ $t('purchases.settlements') }}
              </h2>
              <div class="text-sm text-muted">
                {{ $t('purchases.available') }}:
                <BaseFormatMoney
                  :amount="record.available_amount || 0"
                  :currency="record.currency"
                  class="font-medium text-heading"
                />
              </div>
            </div>
            <BaseCard v-if="editingAllocations" container-class="p-4 md:p-5"
              ><h2 class="mb-4 font-semibold text-section text-heading">
                {{ $t('purchases.apply_to_bills') }}
              </h2>
              <AllocationEditor
                :record="record"
                kind="supplier-payments"
                @saved="allocationsSaved"
            /></BaseCard>
            <PurchaseSettlements kind="supplier-payments" :record="record" />
          </div>
          <div class="space-y-5">
            <BaseCard
              v-if="record.reference || record.notes"
              container-class="p-4 md:p-5"
            >
              <dl class="space-y-4 text-sm">
                <div v-if="record.reference">
                  <dt class="text-muted">{{
                    $t('purchases.supplier_reference')
                  }}</dt>
                  <dd class="mt-1 break-words text-heading">
                    {{ record.reference }}
                  </dd>
                </div>
                <div v-if="record.notes">
                  <dt class="text-muted">{{ $t('purchases.notes') }}</dt>
                  <dd class="mt-1 break-words text-heading">{{ record.notes }}</dd>
                </div>
              </dl>
            </BaseCard>
            <BaseCard v-if="record.refunds?.length" container-class="p-4 md:p-5"
              ><h2 class="mb-3 font-semibold text-section text-heading">
                {{ $t('purchases.supplier-refunds') }}
              </h2>
              <div
                v-for="refund in record.refunds"
                :key="refund.id"
                class="flex justify-between gap-3 py-3 text-sm"
              >
                <router-link
                  :to="`/admin/supplier-refunds/${refund.id}/view`"
                  class="text-primary-600"
                  >{{ refund.number }} ·
                  {{ $t(`purchases.state_${refund.status}`) }}</router-link
                ><BaseFormatMoney
                  :amount="refund.amount || 0"
                  :currency="record.currency"
              /></div
            ></BaseCard>
          </div>
        </div>

        <!-- Hisabkitabb feature v1 changes — the receipt itself. -->
        <BasePdfPreview
          :src="shareableLink"
          :title="record.number ? `${record.number}.pdf` : ''"
        />
      </template>
    </BasePage>

    <!-- The other payments, beside the one on screen (wide screens only) -->
    <RecordListPane
      ref="listPane"
      :search="searchData.searchText"
      :sort-options="sortOptions"
      :sort-field="searchData.orderByField"
      :ascending="getOrderBy"
      :loading="isLoading"
      :empty="!paymentList?.length"
      :empty-text="$t('purchases.empty_supplier-payments')"
      :label="$t('purchases.supplier-payments')"
      @update:search="onSearchText"
      @update:sort-field="setSortField"
      @toggle-order="sortData"
    >
      <RecordListItem
        v-for="payment in (paymentList ?? []).filter(Boolean)"
        :id="'supplier-payment-' + payment.id"
        :key="payment.id"
        :to="`/admin/supplier-payments/${payment.id}/view`"
        :active="hasActiveUrl(payment.id)"
        :title="payment.supplier?.name ?? ''"
        :subtitle="payment.number ?? ''"
        :meta="payment.payment_date"
      >
        <template #amount>
          <BaseFormatMoney
            :amount="payment.amount"
            :currency="payment.currency"
          />
        </template>
      </RecordListItem>
    </RecordListPane>

    <SendSupplierPaymentModal />
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useUserStore } from '@/scripts/stores/user.store'
import { useDialogStore } from '@/scripts/stores/dialog.store'
import { useModalStore } from '@/scripts/stores/modal.store'
import { usePaymentStore } from '@/scripts/features/company/payments/store'
import { purchaseService } from '@/scripts/api/services/purchase.service'
import type { PurchaseRecord } from '@/scripts/types/domain/purchase'
import AllocationEditor from '../components/AllocationEditor.vue'
import PurchaseSettlements from '../components/PurchaseSettlements.vue'
import PurchaseBreadcrumb from '../components/PurchaseBreadcrumb.vue'
import SendSupplierPaymentModal from '../components/SendSupplierPaymentModal.vue'
import { purchaseHelpKeys } from '../navigation'
import { purchaseError } from '../helpers'
import RecordListPane from '@/scripts/components/layout/RecordListPane.vue'
import RecordListItem from '@/scripts/components/layout/RecordListItem.vue'
import { scrollBehavior } from '@/scripts/utils/motion'

const props = defineProps<{ kind: 'supplier-payments' }>()

const route = useRoute()
const router = useRouter()
const user = useUserStore()
const dialogStore = useDialogStore()
const modalStore = useModalStore()
const paymentModeStore = usePaymentStore()
const { t } = useI18n()

const helpKey = purchaseHelpKeys['supplier-payments']

const id = computed(() => Number(route.params.id))
const record = ref<PurchaseRecord | null>(null)
const loading = ref(true)
const busy = ref(false)
const error = ref('')
const showVoid = ref(false)
const voidReason = ref('')
const editingAllocations = ref(false)

const canEdit = computed(() => user.hasAbilities('edit-supplier-payment'))
const canAllocate = computed(() => user.hasAbilities('edit-supplier-payment'))
const canSend = computed(() => user.hasAbilities('edit-supplier-payment'))
const canDelete = computed(() => user.hasAbilities('delete-supplier-payment'))
const canVoid = computed(() => user.hasAbilities('delete-supplier-payment'))
const refundable = computed(
  () =>
    !!record.value &&
    (record.value.available_amount ?? 0) > 0 &&
    record.value.status !== 'VOID' &&
    user.hasAbilities('create-supplier-refund'),
)
const hasSecondaryActions = computed(
  () =>
    !!record.value &&
    ((canEdit.value && record.value.status === 'OPEN') ||
      refundable.value ||
      (canDelete.value && record.value.status === 'OPEN') ||
      (canVoid.value && record.value.status !== 'VOID')),
)

// The receipt behind the payment's hash.
const shareableLink = computed<string | false>(() => {
  const hash = record.value?.unique_hash
  return hash ? `/supplier-payments/pdf/${hash}` : false
})

// The payment mode comes as an id; the names live in the company's
// payment modes, the same store the payment forms use.
const paymentMethodName = computed(() => {
  const methodId = record.value?.payment_method_id
  if (!methodId) return null
  return (
    paymentModeStore.paymentModes.find(
      (mode) => mode.id === methodId,
    )?.name ?? null
  )
})

const allocatedBills = computed(() =>
  (record.value?.allocations ?? [])
    .map((allocation) => allocation.bill)
    .filter((bill): bill is PurchaseRecord => !!bill),
)

const sortOptions = computed(() => [
  { value: 'payment_date', label: t('purchases.payment_date') },
  { value: 'number', label: t('purchases.supplier-payments') },
])

// ----------------------------------------------------------------
// The payments list beside the one on screen
// ----------------------------------------------------------------

const paymentList = ref<PurchaseRecord[] | null>(null)
const isLoading = ref(false)
const currentPageNumber = ref(1)
const lastPageNumber = ref(1)
const listPane = ref<InstanceType<typeof RecordListPane> | null>(null)
const paymentListSection = computed<HTMLElement | null>(
  () => listPane.value?.listEl ?? null,
)

interface SearchData {
  orderBy: string | null
  orderByField: string | null
  searchText: string | null
}

const searchData = reactive<SearchData>({
  orderBy: null,
  orderByField: null,
  searchText: null,
})

const getOrderBy = computed<boolean>(() =>
  searchData.orderBy === 'asc' || searchData.orderBy === null,
)

let searchTimeout: ReturnType<typeof setTimeout> | null = null

function onSearchText(value: string): void {
  searchData.searchText = value
  if (searchTimeout) clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => {
    paymentList.value = []
    loadPayments()
  }, 500)
}

function setSortField(field: string): void {
  searchData.orderByField = field
  paymentList.value = []
  loadPayments()
}

function sortData(): void {
  searchData.orderBy = searchData.orderBy === 'asc' ? 'desc' : 'asc'
  paymentList.value = []
  loadPayments()
}

function hasActiveUrl(paymentId: number): boolean {
  return Number(route.params.id) === paymentId
}

async function loadPayments(
  pageNumber?: number,
  fromScrollListener = false,
): Promise<void> {
  if (isLoading.value) return

  const params: Record<string, unknown> = { page: pageNumber }
  if (searchData.searchText) params.search = searchData.searchText
  if (searchData.orderBy != null) params.orderBy = searchData.orderBy
  if (searchData.orderByField != null) {
    params.orderByField = searchData.orderByField
  }

  isLoading.value = true
  const response = await purchaseService
    .list('supplier-payments', params)
    .catch(() => null)
  isLoading.value = false

  // A failed page is skipped, and the next scroll or search tries again
  if (!response) return

  paymentList.value = [...(paymentList.value ?? []), ...response.data]
  currentPageNumber.value = pageNumber ?? 1
  lastPageNumber.value = response.meta.last_page

  const paymentFound = paymentList.value.find(
    (payment) => payment.id === Number(route.params.id),
  )

  if (
    !fromScrollListener &&
    !paymentFound &&
    currentPageNumber.value < lastPageNumber.value &&
    Object.keys(params).length === 1
  ) {
    loadPayments(++currentPageNumber.value)
  }

  if (paymentFound && !fromScrollListener) {
    setTimeout(() => scrollToPayment(), 500)
  }
}

function scrollToPayment(): void {
  const el = document.getElementById(`supplier-payment-${route.params.id}`)
  const list = paymentListSection.value
  if (el && list) {
    // Scroll the list pane alone; scrollIntoView would also move the page
    list.scrollTo({
      top: el.offsetTop - list.offsetTop - 8,
      behavior: scrollBehavior(),
    })
    el.classList.add('shake')
    addScrollListener()
  }
}

function addScrollListener(): void {
  paymentListSection.value?.addEventListener('scroll', (ev) => {
    const target = ev.target as HTMLElement
    if (
      target.scrollTop > 0 &&
      target.scrollTop + target.clientHeight > target.scrollHeight - 200
    ) {
      if (currentPageNumber.value < lastPageNumber.value) {
        loadPayments(++currentPageNumber.value, true)
      }
    }
  })
}

// ----------------------------------------------------------------
// The payment on screen
// ----------------------------------------------------------------

async function load(): Promise<void> {
  if (!route.params.id) return

  loading.value = true
  error.value = ''
  try {
    record.value = await purchaseService.get('supplier-payments', id.value)
  } catch (e) {
    error.value = purchaseError(e)
  } finally {
    loading.value = false
  }
}

async function allocationsSaved(): Promise<void> {
  editingAllocations.value = false
  await load()
}

async function act(action: string): Promise<void> {
  busy.value = true
  error.value = ''
  try {
    await purchaseService.action(
      'supplier-payments',
      id.value,
      action,
      action === 'void' ? voidReason.value : undefined,
    )
    showVoid.value = false
    await load()
  } catch (e) {
    error.value = purchaseError(e)
  } finally {
    busy.value = false
  }
}

// Hisabkitabb feature v1 changes — send the receipt, the way the sales
// payment page does.
function onPaymentSend(): void {
  modalStore.openModal({
    title: t('payments.send_payment'),
    componentName: 'SendSupplierPaymentModal',
    id: id.value,
    data: record.value,
    variant: 'lg',
    refreshData: () => load(),
  })
}

async function removePayment(): Promise<void> {
  const confirmed = await dialogStore.openDialog({
    title: t('general.are_you_sure'),
    message: t('purchases.confirm_delete_payment'),
    yesLabel: t('general.ok'),
    noLabel: t('general.cancel'),
    variant: 'danger',
    hideNoButton: false,
    size: 'lg',
  })

  if (!confirmed) return

  busy.value = true
  error.value = ''
  try {
    await purchaseService.remove('supplier-payments', id.value)
    router.push('/admin/supplier-payments')
  } catch (e) {
    error.value = purchaseError(e)
    busy.value = false
  }
}

// The company's payment modes, for the payment-method name.
paymentModeStore.fetchPaymentModes({ limit: 'all' })

loadPayments()

watch(
  () => [props.kind, route.params.id],
  () => {
    editingAllocations.value = false
    showVoid.value = false
    load()
  },
  { immediate: true },
)
</script>
