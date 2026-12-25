import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { relativeTime } from '@/scripts/utils/format-date'
import { useCustomerPortalStore } from '../store'
import type { CustomerShipmentTracking } from '../store'

/** Shared visible-tab polling and manual-refresh state for both portal views. */
export function useCustomerShipmentTracking() {
  const store = useCustomerPortalStore()
  const tracking = ref<CustomerShipmentTracking | null>(null)
  const loading = ref(false)
  const initialized = ref(false)
  const loadError = ref(false)
  const lastRefreshedAt = ref<Date | null>(null)
  const cooldownUntil = ref(0)
  const clock = ref(Date.now())
  let pollTimer: ReturnType<typeof setInterval> | undefined
  let clockTimer: ReturnType<typeof setInterval> | undefined
  let disposed = false

  const shipments = computed(() => tracking.value?.shipments ?? [])
  const cooldownRemaining = computed(() => Math.max(0, Math.ceil((cooldownUntil.value - clock.value) / 1000)))
  const lastRefreshed = computed(() => {
    clock.value
    return lastRefreshedAt.value ? relativeTime(lastRefreshedAt.value) : ''
  })

  async function load(manual = false): Promise<void> {
    if (loading.value) return
    loading.value = true
    if (manual) cooldownUntil.value = Date.now() + 10000

    try {
      tracking.value = await store.fetchShipmentTracking()
      loadError.value = false
      lastRefreshedAt.value = new Date()
    } catch {
      loadError.value = true
    } finally {
      initialized.value = true
      loading.value = false
      clock.value = Date.now()
    }
  }

  function refresh(): void {
    if (cooldownRemaining.value > 0) return
    void load(true)
  }

  onMounted(async () => {
    await load()
    if (disposed) return
    const seconds = Math.max(30, tracking.value?.refresh_seconds ?? 30)
    pollTimer = setInterval(() => {
      if (document.visibilityState === 'visible') void load()
    }, seconds * 1000)
    clockTimer = setInterval(() => {
      clock.value = Date.now()
    }, 1000)
  })

  onBeforeUnmount(() => {
    disposed = true
    if (pollTimer) clearInterval(pollTimer)
    if (clockTimer) clearInterval(clockTimer)
  })

  return {
    shipments,
    loading,
    initialized,
    loadError,
    lastRefreshed,
    cooldownRemaining,
    refresh,
  }
}
