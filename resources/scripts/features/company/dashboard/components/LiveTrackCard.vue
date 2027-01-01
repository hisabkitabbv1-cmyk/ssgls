<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useUserStore } from '../../../../stores/user.store'
import { useCompanyStore } from '../../../../stores/company.store'
import { client } from '@/scripts/api/client'
import { lrReceiptsEnabled } from '@/scripts/utils/modules'

import type { ColumnDef } from '@/scripts/components/table/DataTable.vue'

type TableColumn = Omit<ColumnDef, 'label'> & { label?: string }

interface LiveTrackTrip {
  id: number
  number: string
  vehicle_number: string | null
  driver: string | null
  status: string
  position: null | {
    city?: string | null
    address?: string | null
    latitude: number
    longitude: number
  }
  lrs: Array<{
    id: number
    number: string
    from: string | null
    to: string | null
  }>
}

const { t } = useI18n()
const userStore = useUserStore()
const companyStore = useCompanyStore()

const liveTrackTrips = ref<LiveTrackTrip[]>([])
const liveTrackLoaded = ref(false)
const canViewLiveTrack = computed(
  () => lrReceiptsEnabled() && userStore.hasAbilities('lr-receipts:view-transport-tracking'),
)

async function loadLiveTrack(): Promise<void> {
  if (!canViewLiveTrack.value || !companyStore.selectedCompany || companyStore.isAdminMode) {
    liveTrackTrips.value = []
    liveTrackLoaded.value = true
    return
  }

  liveTrackLoaded.value = false
  try {
    const { data } = await client.get('/api/v1/lr-receipts/tracking/live')
    const all = (data?.data?.trips ?? []) as LiveTrackTrip[]
    const active = all.filter((trip) => trip.status === 'LIVE' || trip.status === 'STALE')
    active.sort((a, b) => (a.status === b.status ? 0 : (a.status === 'LIVE' ? -1 : 1)))
    liveTrackTrips.value = active.slice(0, 4)
  } catch {
    liveTrackTrips.value = []
  } finally {
    liveTrackLoaded.value = true
  }
}

watch(
  [() => companyStore.selectedCompany?.id, () => canViewLiveTrack.value],
  () => void loadLiveTrack(),
  { immediate: true },
)

const liveTrackColumns = computed<TableColumn[]>(() => [
  {
    key: 'trip',
    label: t('dashboard.live_track_card.trip'),
    mobile: 'title',
  },
  {
    key: 'lrs',
    label: t('dashboard.live_track_card.lrs_route'),
    mobile: 'subtitle',
  },
  {
    key: 'location',
    label: t('dashboard.live_track_card.location'),
    mobile: 'subtitle',
  },
  {
    key: 'status',
    label: t('dashboard.live_track_card.status'),
    align: 'end',
    mobile: 'badge',
  },
])

function liveTrackLink(row: { id?: number | string }): string {
  return `/admin/modules/lr-receipts/trips/${row.id}?view=tracking`
}

function liveTrackRoute(row: LiveTrackTrip): string {
  const firstFrom = row.lrs.find((lr) => lr.from)?.from
  const lastTo = [...row.lrs].reverse().find((lr) => lr.to)?.to
  if (firstFrom && lastTo) return `${firstFrom} → ${lastTo}`
  return firstFrom || lastTo || '—'
}

function liveTrackLocation(row: LiveTrackTrip): string {
  if (row.position?.city) return row.position.city
  if (row.position?.address) return row.position.address
  if (row.position) return `${row.position.latitude.toFixed(4)}, ${row.position.longitude.toFixed(4)}`
  return '—'
}
</script>

<template>
  <div v-if="canViewLiveTrack" class="live-track">
    <div class="flex items-center justify-between mb-3">
      <h2 class="flex items-center gap-2.5 font-semibold text-section text-heading">
        <span class="flex items-center justify-center w-8 h-8 rounded-lg bg-primary-50 text-primary-600" aria-hidden="true">
          <BaseIcon name="TruckIcon" class="w-4.5 h-4.5" />
        </span>
        {{ $t('dashboard.live_track_card.title') }}
      </h2>

      <router-link
        to="/admin/modules/lr-receipts/trips"
        class="text-sm font-medium rounded-md text-primary-600 hover:text-primary-700 focus-visible:outline-2"
      >
        {{ $t('dashboard.live_track_card.view_all') }}
      </router-link>
    </div>

    <BaseTable
      :data="liveTrackTrips"
      :columns="liveTrackColumns"
      :loading="!liveTrackLoaded"
      :row-to="liveTrackLink"
    >
      <template #cell-trip="{ row }">
        <router-link
          :to="liveTrackLink(row.data)"
          class="font-medium text-heading hover:text-primary-600"
        >
          {{ row.data.number }}<span v-if="row.data.vehicle_number"> · {{ row.data.vehicle_number }}</span>
        </router-link>
        <p v-if="row.data.driver" class="mt-0.5 text-xs text-muted">{{ row.data.driver }}</p>
      </template>

      <template #cell-lrs="{ row }">
        <p class="font-medium text-heading">
          {{ row.data.lrs.slice(0, 4).map((lr: { number: string }) => lr.number).join(', ') || '—' }}
        </p>
        <p class="mt-0.5 text-xs text-muted">{{ liveTrackRoute(row.data) }}</p>
      </template>

      <template #cell-location="{ row }">
        <span class="text-body">{{ liveTrackLocation(row.data) }}</span>
      </template>

      <template #cell-status="{ row }">
        <BaseStatusPill :tone="row.data.status === 'LIVE' ? 'green' : 'yellow'">
          {{ row.data.status }}
        </BaseStatusPill>
      </template>

      <template #empty>
        <BaseEmptyPlaceholder
          compact
          art="due"
          :ghost="3"
          :title="$t('dashboard.live_track_card.empty_title')"
          :description="$t('dashboard.live_track_card.empty_description')"
        >
          <template #actions>
            <BaseButton size="sm" variant="primary-outline" @click="$router.push('/admin/modules/lr-receipts/trips')">
              {{ $t('dashboard.live_track_card.view_all') }}
            </BaseButton>
          </template>
        </BaseEmptyPlaceholder>
      </template>
    </BaseTable>
  </div>
</template>
