<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import CashflowChart from '@/scripts/components/charts/CashflowChart.vue'
import CashflowTable from '@/scripts/components/charts/CashflowTable.vue'
import { useBreakpoints } from '@/scripts/composables/use-breakpoints'
import { formatPeriodRange, periodParams, yearPresets } from '@/scripts/utils/period'
import type { PeriodValue } from '@/scripts/utils/period'
import { useCustomerPortalStore } from '../store'

const store = useCustomerPortalStore()
const { t } = useI18n()
const { isPhone } = useBreakpoints()
const isLoaded = ref<boolean>(false)
const loadError = ref<boolean>(false)
const period = ref<PeriodValue>({ preset: 'this_year' })
const presets = computed(() => yearPresets(t))
const periodSummary = computed<string>(() => {
  const resolved = store.chartData.period

  return resolved
    ? formatPeriodRange(resolved.from, resolved.to, store.currentCompanyLanguage ?? undefined)
    : ''
})
const seriesLabels = computed<[string, string, string]>(() => [
  t('dashboard.chart_info.total_sales'),
  t('dashboard.chart_info.total_receipts'),
  t('dashboard.chart_info.total_expense'),
])

onMounted(() => {
  void load()
})

async function load(): Promise<void> {
  loadError.value = false

  try {
    await store.loadDashboard(periodParams(period.value))
  } catch {
    loadError.value = true
  } finally {
    isLoaded.value = true
  }
}

function selectPeriod(value: PeriodValue): void {
  period.value = value
  void load()
}
</script>

<template>
  <section class="border glass rounded-xl" aria-labelledby="customer-portal-cashflow">
    <div
      v-if="loadError"
      class="flex flex-wrap items-center justify-between gap-3 p-5 md:p-7"
      role="alert"
    >
      <span class="text-sm text-body">{{ $t('customer_portal.cashflow_load_failed') }}</span>
      <BaseButton size="sm" variant="primary-outline" @click="load">
        {{ $t('general.retry') }}
      </BaseButton>
    </div>

    <template v-else-if="isLoaded">
      <div class="px-5 pt-5 md:px-7 md:pt-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <h2 id="customer-portal-cashflow" class="flex items-center gap-2.5 font-semibold text-section text-heading">
            <span class="flex items-center justify-center w-8 h-8 rounded-lg bg-primary-50 text-primary-600" aria-hidden="true">
              <BaseIcon name="PresentationChartLineIcon" class="w-4.5 h-4.5" />
            </span>
            {{ $t('dashboard.cashflow.title') }}
          </h2>

          <BasePeriodPicker
            :model-value="period"
            :presets="presets"
            :summary="periodSummary"
            @update:model-value="selectPeriod"
          />
        </div>

        <ul role="list" class="grid grid-cols-1 p-0 m-0 mt-5 list-none gap-x-6 gap-y-5 md:grid-cols-2">
          <li class="flex items-center min-w-0 gap-3">
            <span class="flex items-center justify-center w-10 h-10 rounded-xl shrink-0 bg-chart-1/12 text-chart-1" aria-hidden="true">
              <BaseIcon name="DocumentTextIcon" class="w-5 h-5" />
            </span>
            <div class="min-w-0">
              <p class="text-sm truncate text-muted">{{ seriesLabels[0] }}</p>
              <p class="text-base font-semibold md:text-lg text-heading">
                <BaseFormatMoney
                  :amount="store.chartData.salesTotal ?? 0"
                  :currency="store.currency"
                  proportional
                />
              </p>
            </div>
          </li>

          <li class="flex items-center min-w-0 gap-3">
            <span class="flex items-center justify-center w-10 h-10 rounded-xl shrink-0 bg-chart-2/12 text-chart-2" aria-hidden="true">
              <BaseIcon name="BanknotesIcon" class="w-5 h-5" />
            </span>
            <div class="flex-1 min-w-0">
              <p class="text-sm truncate text-muted">
                {{ $t('dashboard.recent_invoices_card.amount_due') }}
              </p>
              <p class="text-base font-semibold md:text-lg text-heading">
                <BaseFormatMoney :amount="store.totalDueAmount" :currency="store.currency" proportional />
              </p>
              <p class="text-sm text-muted">
                {{ store.dueInvoiceCount }}
                {{ store.transportMode
                  ? $t('customer_portal.due_invoice_receipts')
                  : $t('dashboard.recent_invoices_card.title')
                }}
              </p>
            </div>
          </li>
        </ul>
      </div>

      <div class="px-2 pt-5 pb-3 md:px-5 md:pb-5">
        <CashflowChart
          :labels="store.chartData.months ?? []"
          :sales="store.chartData.invoiceTotals ?? []"
          :series-labels="seriesLabels"
          :currency="store.currency"
          :height="isPhone ? 200 : 260"
          :aria-label="$t('dashboard.cashflow.title')"
          :empty-hint="$t('customer_portal.cashflow_empty_hint')"
        />
      </div>

      <CashflowTable
        :labels="store.chartData.months ?? []"
        :sales="store.chartData.invoiceTotals ?? []"
        :series-labels="seriesLabels"
        :caption="$t('dashboard.cashflow.title')"
        :granularity="store.chartData.period?.granularity"
        :currency="store.currency"
      />
    </template>

    <BaseContentPlaceholders v-else :rounded="true" class="p-5 md:p-7">
      <BaseContentPlaceholdersText class="w-40 h-5" :lines="1" />
      <BaseContentPlaceholdersText class="w-32 h-10 mt-5" :lines="1" />
      <BaseContentPlaceholdersBox class="w-full mt-6 h-52" />
    </BaseContentPlaceholders>
  </section>
</template>
