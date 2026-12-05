<script setup lang="ts">
// HisabKitab feature — this file carries HisabKitab changes.
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useCustomerStore } from '../../features/company/customers/store'
import { useModalStore } from '../../stores/modal.store'
import { useUserStore } from '../../stores/user.store'
import { customerService } from '../../api/services/customer.service'
import { ABILITIES } from '../../config/abilities'
import CustomerModal from '../../features/company/customers/components/CustomerModal.vue'

interface Props {
  modelValue?: string | number | Record<string, unknown> | null
  selectedCustomer?: Record<string, unknown> | null
  fetchAll?: boolean
  showAction?: boolean
  /** For an optional customer, such as on an expense */
  canDeselect?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  modelValue: '',
  selectedCustomer: null,
  fetchAll: false,
  showAction: false,
  canDeselect: false,
})

const emit = defineEmits<{
  (e: 'update:modelValue', value: string | number | Record<string, unknown> | null): void
}>()

const { t } = useI18n()
const modalStore = useModalStore()
const customerStore = useCustomerStore()
const userStore = useUserStore()

const selectedCustomer = computed({
  get: () => props.modelValue,
  set: (value) => {
    emit('update:modelValue', value as string | number | Record<string, unknown> | null)
  },
})

const loadedOptionIds = new Set<number>()
const resolvedCustomerCache = new Map<number, Record<string, unknown>>()

async function searchCustomers(search: string) {
  const data: Record<string, unknown> = { search }

  if (props.fetchAll) {
    data.limit = 'all'
  }

  const response = await customerStore.fetchCustomers(data)
  const results = [...(response.data ?? [])]

  // A customer just added here may sort past the first page of results
  if (created.value && !results.some((c: Record<string, unknown>) => c.id === created.value?.id)) {
    results.unshift(created.value as typeof results[0])
  }

  if (props.selectedCustomer?.id && !results.some((c: Record<string, unknown>) => c.id === props.selectedCustomer?.id)) {
    results.unshift(props.selectedCustomer as typeof results[0])
  }

  if (results.length > 0 && customerStore.editCustomer) {
    const customerFound = results.find(
      (c: Record<string, unknown>) => c.id === customerStore.editCustomer?.id
    )
    if (!customerFound) {
      const editCopy = { ...customerStore.editCustomer }
      results.unshift(editCopy as typeof results[0])
    }
  }

  const selectedId = typeof props.modelValue === 'number'
    ? props.modelValue
    : Number(props.modelValue || 0)

  if (
    !search &&
    selectedId > 0 &&
    !results.some((c: Record<string, unknown>) => Number(c.id) === selectedId)
  ) {
    let fallbackCustomer = resolvedCustomerCache.get(selectedId)
    if (!fallbackCustomer) {
      try {
        const singleResponse = await customerService.get(selectedId)
        if (singleResponse.data?.id) {
          fallbackCustomer = singleResponse.data as unknown as Record<string, unknown>
          resolvedCustomerCache.set(selectedId, fallbackCustomer)
        }
      } catch {
        // Ignore if the customer no longer exists
      }
    }
    if (fallbackCustomer) {
      results.unshift(fallbackCustomer as typeof results[0])
    }
  }

  loadedOptionIds.clear()
  for (const item of results) {
    if (item?.id) {
      loadedOptionIds.add(Number(item.id))
    }
  }

  return results
}

const created = ref<Record<string, unknown> | null>(null)

// Remounting the select reloads its options, so the new customer shows by name
const reloadKey = ref<number>(0)

watch(
  () => [props.modelValue, props.selectedCustomer?.id] as const,
  ([modelVal, selectedObjId]) => {
    const id = Number(modelVal || 0)
    if (!id) return
    if (selectedObjId && Number(selectedObjId) === id && !loadedOptionIds.has(id)) {
      reloadKey.value++
      return
    }
    if (!loadedOptionIds.has(id) && !props.selectedCustomer?.id) {
      reloadKey.value++
    }
  },
)

function addCustomer(): void {
  customerStore.resetCurrentCustomer()

  modalStore.openModal({
    title: t('customers.add_new_customer'),
    componentName: 'CustomerModal',
    refreshData: (customer: unknown) => {
      const saved = customer as Record<string, unknown> | undefined

      if (saved?.id) {
        created.value = saved
        reloadKey.value++
        selectedCustomer.value = saved.id as number
      }
    },
  })
}
</script>

<template>
  <BaseMultiselect
    :key="reloadKey"
    v-model="selectedCustomer"
    v-bind="$attrs"
    track-by="name"
    value-prop="id"
    label="name"
    :filter-results="false"
    resolve-on-load
    :delay="500"
    :searchable="true"
    :options="searchCustomers"
    label-value="name"
    :placeholder="$t('customers.type_or_click')"
    :can-deselect="canDeselect"
    class="w-full"
  >
    <template v-if="showAction" #action>
      <BaseSelectAction
        v-if="userStore.hasAbilities(ABILITIES.CREATE_CUSTOMER)"
        @click="addCustomer"
      >
        <BaseIcon
          name="UserPlusIcon"
          class="h-4 me-2 -ms-2 text-center text-primary-400"
        />

        {{ $t('customers.add_new_customer') }}
      </BaseSelectAction>
    </template>
  </BaseMultiselect>

  <CustomerModal />
</template>
