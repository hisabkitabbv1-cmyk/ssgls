<script setup lang="ts">
import { computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useCompanyStore } from '../../../../stores/company.store'
import { useUserStore } from '../../../../stores/user.store'
import { useDashboardStore } from '../store'
import { lrReceiptsEnabled } from '@/scripts/utils/modules'
import { ABILITIES } from '@/scripts/config/abilities'
import { formatPeriodRange, periodParams, yearPresets } from '@/scripts/utils/period'
import ReceivablesHero from '../components/ReceivablesHero.vue'
import PayablesCard from '../components/PayablesCard.vue'
import LiveTrackCard from '../components/LiveTrackCard.vue'
import DashboardChart from '../components/DashboardChart.vue'
import DashboardTable from '../components/DashboardTable.vue'
import SendInvoiceModal from '@/scripts/features/company/invoices/components/SendInvoiceModal.vue'
import CreditNoteModal from '@/scripts/features/company/invoices/components/CreditNoteModal.vue'
import SendEstimateModal from '@/scripts/features/company/estimates/components/SendEstimateModal.vue'

interface Count {
  key: string
  to: string
  value: number
  label: string
}

const route = useRoute()
const router = useRouter()
const companyStore = useCompanyStore()
const userStore = useUserStore()
const dashboardStore = useDashboardStore()

// [Hisabkitabb feature v1] the transport suite adds receipt and quotation
// pills to the upstream counts; they follow the per-company module switch.
const { t } = useI18n()

const presets = computed(() => yearPresets(t))

// The dates behind the current choice, e.g. what "This year" means for a
// fiscal year that opens in April
const periodSummary = computed<string>(() => {
  const resolved = dashboardStore.resolvedPeriod

  return resolved
    ? formatPeriodRange(resolved.from, resolved.to, userStore.currentUserSettings.language)
    : ''
})

// The customer and document counts: context, so they stay quiet.
// HisabKitab feature — the receipt and quotation pills exist only while the
// transport suite is on, and then upstream's Invoices and Estimates pills
// leave, the way the sidebar entries do.
const counts = computed<Count[]>(() => {
  const stats = dashboardStore.stats
  const list: Count[] = []

  if (userStore.hasAbilities(ABILITIES.VIEW_CUSTOMER)) {
    list.push({ key: 'customers', to: '/admin/customers', value: stats.totalCustomerCount, label: t('dashboard.counts.customers', stats.totalCustomerCount) })
  }
  if (userStore.hasAbilities(ABILITIES.VIEW_INVOICE) && !lrReceiptsEnabled()) {
    list.push({ key: 'invoices', to: '/admin/invoices', value: stats.totalInvoiceCount, label: t('dashboard.counts.invoices', stats.totalInvoiceCount) })
  }
  if (userStore.hasAbilities('lr-receipts:view-invoice-receipts') && lrReceiptsEnabled()) {
    list.push({ key: 'invoice_receipts', to: '/admin/invoice-receipts', value: stats.totalInvoiceReceiptCount, label: t('dashboard.counts.invoice_receipts', stats.totalInvoiceReceiptCount) })
  }
  if (userStore.hasAbilities('lr-receipts:view-lr-receipts') && lrReceiptsEnabled()) {
    list.push({ key: 'lr_receipts', to: '/admin/lr-receipts', value: stats.totalLrReceiptCount, label: t('dashboard.counts.lr_receipts', stats.totalLrReceiptCount) })
  }
  if (userStore.hasAbilities('lr-receipts:view-lorry-receipts') && lrReceiptsEnabled()) {
    list.push({ key: 'lorry_receipts', to: '/admin/lorry-receipts', value: stats.totalLorryReceiptCount, label: t('dashboard.counts.lorry_receipts', stats.totalLorryReceiptCount) })
  }
  if (userStore.hasAbilities(ABILITIES.VIEW_ESTIMATE) && !lrReceiptsEnabled()) {
    list.push({ key: 'estimates', to: '/admin/estimates', value: stats.totalEstimateCount, label: t('dashboard.counts.estimates', stats.totalEstimateCount) })
  }
  if (userStore.hasAbilities(ABILITIES.VIEW_ESTIMATE) && lrReceiptsEnabled()) {
    list.push({ key: 'quotations', to: '/admin/quotations', value: stats.totalQuotationCount, label: t('dashboard.counts.quotations', stats.totalQuotationCount) })
  }

  return list
})

function load(): void {
  if (
    companyStore.selectedCompany &&
    !companyStore.isAdminMode &&
    userStore.hasAbilities('dashboard')
  ) {
    void dashboardStore.loadData(periodParams(dashboardStore.period))
  }
}

watch([() => dashboardStore.period, () => companyStore.selectedCompany?.id], load, {
  immediate: true,
})

onMounted(() => {
  const meta = route.meta as { ability?: string; isOwner?: boolean }

  if (meta.ability && !userStore.hasAbilities(meta.ability)) {
    router.push({ name: 'settings.account' })
  } else if (meta.isOwner && !userStore.isOwner) {
    router.push({ name: 'settings.account' })
  }
})
</script>

<template>
  <BasePage>
    <BasePageHeader :help="$t('page_help.dashboard')" :title="$t('navigation.dashboard')" phone-actions="inline">
      <template #actions>
        <BasePeriodPicker
          v-model="dashboardStore.period"
          :presets="presets"
          :summary="periodSummary"
        />
      </template>
    </BasePageHeader>

    <div class="flex flex-col gap-5 md:gap-6">
      <!-- A failed load says so, instead of leaving the placeholders up -->
      <div
        v-if="dashboardStore.loadError"
        class="flex flex-wrap items-center justify-between gap-3 p-4 border rounded-xl border-line-light bg-surface"
        role="alert"
      >
        <span class="text-sm text-body">{{ $t('dashboard.load_failed') }}</span>
        <BaseButton size="sm" variant="primary-outline" @click="load">
          {{ $t('general.retry') }}
        </BaseButton>
      </div>

      <template v-if="dashboardStore.isDashboardDataLoaded || !dashboardStore.loadError">
        <ReceivablesHero v-if="userStore.hasAbilities(ABILITIES.VIEW_INVOICE)" />

        <div
          v-if="counts.some((count) => count.value > 0) && dashboardStore.isDashboardDataLoaded"
          class="flex flex-wrap items-center -mt-1 gap-x-6 gap-y-2 md:-mt-2"
        >
          <router-link
            v-for="count in counts"
            :key="count.key"
            :to="count.to"
            class="text-sm rounded-md text-muted hover:text-heading focus-visible:outline-2"
          >
            <span class="font-semibold tabular text-heading">{{ count.value }}</span>
            {{ count.label }}
          </router-link>
        </div>

        <PayablesCard v-if="userStore.hasAbilities('view-bill')" />
        <LiveTrackCard />
        <DashboardChart />
        <DashboardTable />
      </template>
    </div>
  </BasePage>

  <SendInvoiceModal />
  <CreditNoteModal />
  <SendEstimateModal />
</template>
