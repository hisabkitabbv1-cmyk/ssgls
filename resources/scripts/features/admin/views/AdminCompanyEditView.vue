<template>
  <BasePage v-if="!isLoading">
    <BasePageHeader :title="$t('administration.companies.edit_company')">
      <BaseBreadcrumb>
        <BaseBreadcrumbItem :title="$t('general.home')" to="dashboard" />
        <BaseBreadcrumbItem
          :title="$t('administration.companies.title')"
          to="/admin/administration/companies"
        />
        <BaseBreadcrumbItem
          :title="$t('administration.companies.edit_company')"
          to="#"
          active
        />
      </BaseBreadcrumb>
    </BasePageHeader>

    <form @submit.prevent="submitForm">
      <BaseCard class="mt-6">
        <BaseInputGrid class="mt-5">
          <BaseInputGroup
            :label="$t('administration.companies.company_name')"
            :error="v$.name.$error && v$.name.$errors[0].$message"
            required
          >
            <BaseInput
              v-model="formData.name"
              :invalid="v$.name.$error"
              @blur="v$.name.$touch()"
            />
          </BaseInputGroup>

          <BaseInputGroup
            :label="$t('administration.companies.owner')"
            :error="v$.owner_id.$error && v$.owner_id.$errors[0].$message"
            required
          >
            <BaseMultiselect
              v-model="formData.owner_id"
              label="name"
              :invalid="v$.owner_id.$error"
              :options="searchUsers"
              value-prop="id"
              :can-deselect="false"
              :can-clear="false"
              searchable
              :filter-results="false"
              :min-chars="0"
              :resolve-on-load="true"
              :delay="300"
              object
              track-by="name"
              @select="onOwnerSelect"
            />
          </BaseInputGroup>

          <BaseInputGroup :label="$t('settings.company_info.tax_id')">
            <BaseInput v-model="formData.tax_id" type="text" />
          </BaseInputGroup>

          <BaseInputGroup :label="$t('settings.company_info.vat_id')">
            <BaseInput v-model="formData.vat_id" type="text" />
          </BaseInputGroup>
        </BaseInputGrid>

        <BaseDivider class="my-6" />

        <h3 class="text-lg font-medium text-heading mb-4">
          {{ $t('administration.companies.address') }}
        </h3>

        <BaseInputGrid>
          <BaseInputGroup :label="$t('settings.company_info.phone')">
            <BaseInput v-model="formData.address.phone" />
          </BaseInputGroup>

          <BaseInputGroup :label="$t('settings.company_info.country')">
            <BaseMultiselect
              v-model="formData.address.country_id"
              label="name"
              :options="globalStore.countries"
              value-prop="id"
              :can-deselect="true"
              :can-clear="false"
              searchable
              track-by="name"
            />
          </BaseInputGroup>

          <BaseInputGroup :label="$t('settings.company_info.state')">
            <BaseInput v-model="formData.address.state" type="text" />
          </BaseInputGroup>

          <BaseInputGroup :label="$t('settings.company_info.city')">
            <BaseInput v-model="formData.address.city" type="text" />
          </BaseInputGroup>

          <BaseInputGroup :label="$t('settings.company_info.zip')">
            <BaseInput v-model="formData.address.zip" />
          </BaseInputGroup>

          <BaseInputGroup :label="$t('settings.company_info.address')">
            <BaseTextarea
              v-model="formData.address.address_street_1"
              rows="2"
            />
          </BaseInputGroup>
        </BaseInputGrid>

        <BaseButton
          :loading="isSaving"
          :disabled="isSaving"
          type="submit"
          class="mt-6"
        >
          <template #left="slotProps">
            <BaseIcon
              v-if="!isSaving"
              :class="slotProps.class"
              name="ArrowDownOnSquareIcon"
            />
          </template>
          {{ $t('general.save') }}
        </BaseButton>
      </BaseCard>

      <!-- HisabKitab feature — the per-company master switch: a provisioning
           decision the super admin makes per company; company members see the
           effect but cannot flip it. Two sides: the HisabKitab transport
           suite, or exact vanilla InvoiceShelf (HisabKitabb naming only). -->
      <BaseCard class="mt-6">
        <h3 class="text-lg font-medium text-heading mb-1">
          {{ $t('administration.companies.modules_title') }}
        </h3>
        <p class="text-sm text-muted mb-4">
          {{ $t('administration.companies.modules_description') }}
        </p>

        <fieldset
          class="space-y-3"
          :disabled="!modulesLoaded"
        >
          <legend class="sr-only">
            {{ $t('administration.companies.modules_title') }}
          </legend>
          <BaseRadio
            v-model="companyMode"
            name="company-mode"
            value="transport"
            :label="$t('administration.companies.mode_transport')"
          />
          <p class="text-sm text-muted -mt-2 ml-7">
            {{ $t('administration.companies.mode_transport_description') }}
          </p>
          <BaseRadio
            v-model="companyMode"
            name="company-mode"
            value="invoice"
            :label="$t('administration.companies.mode_invoice')"
          />
          <p class="text-sm text-muted -mt-2 ml-7">
            {{ $t('administration.companies.mode_invoice_description') }}
          </p>
        </fieldset>
      </BaseCard>
    </form>
  </BasePage>

  <BaseGlobalLoader v-else />
</template>

<script setup lang="ts">
import { reactive, ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { required, helpers } from '@vuelidate/validators'
import { useVuelidate } from '@vuelidate/core'
import { useGlobalStore } from '../../../stores/global.store'
import { useAdminStore } from '../stores/admin.store'
import { client } from '../../../api/client'
import { API } from '../../../api/endpoints'

interface OwnerOption {
  id: number
  name: string
  email: string
}

interface CompanyFormData {
  name: string
  owner_id: OwnerOption | null
  vat_id: string
  tax_id: string
  address: {
    address_street_1: string
    address_street_2: string
    country_id: number | null
    state: string
    city: string
    phone: string
    zip: string
  }
}

const route = useRoute()
const router = useRouter()
const globalStore = useGlobalStore()
const adminStore = useAdminStore()
const { t } = useI18n()

const isLoading = ref<boolean>(true)
const isSaving = ref<boolean>(false)
// HisabKitab feature — the two-sided per-company master switch, loaded from
// and saved to the admin modules endpoint. Transport = the HisabKitab
// transport suite on top of vanilla InvoiceShelf; Invoice = exact vanilla
// InvoiceShelf behavior with HisabKitabb naming only.
const companyMode = ref<'transport' | 'invoice'>('transport')
const modulesLoaded = ref<boolean>(false)

async function fetchModules(): Promise<void> {
  const { data } = await client.get(
    `${API.SUPER_ADMIN_COMPANIES}/${route.params.id as string}/modules`,
  )

  companyMode.value = data.data.lr_receipts ? 'transport' : 'invoice'
  modulesLoaded.value = true
}

async function onModeChange(mode: 'transport' | 'invoice'): Promise<void> {
  await client.put(`${API.SUPER_ADMIN_COMPANIES}/${route.params.id as string}/modules`, {
    lr_receipts: mode === 'transport',
  })
}

watch(companyMode, (newValue, oldValue) => {
  if (modulesLoaded.value && newValue !== oldValue) {
    onModeChange(newValue)
  }
})


const formData = reactive<CompanyFormData>({
  name: '',
  owner_id: null,
  vat_id: '',
  tax_id: '',
  address: {
    address_street_1: '',
    address_street_2: '',
    country_id: null,
    state: '',
    city: '',
    phone: '',
    zip: '',
  },
})

const rules = computed(() => ({
  name: {
    required: helpers.withMessage(t('validation.required'), required),
  },
  owner_id: {
    required: helpers.withMessage(t('validation.required'), required),
  },
}))

const v$ = useVuelidate(
  rules,
  computed(() => formData)
)

onMounted(async () => {
  await globalStore.fetchCountries()
  const response = await adminStore.fetchCompany(route.params.id as string)
  const company = response.data
  // HisabKitab feature — the module switches load with the company; a
  // failure to load them must not block the page.
  try {
    await fetchModules()
  } catch {
    modulesLoaded.value = false
  }


  formData.name = company.name
  formData.vat_id = company.vat_id ?? ''
  formData.tax_id = company.tax_id ?? ''

  if (company.owner) {
    formData.owner_id = {
      id: company.owner.id,
      name: company.owner.name,
      email: company.owner.email,
    }
  }

  if (company.address) {
    formData.address.address_street_1 = company.address.address_street_1 ?? ''
    formData.address.address_street_2 = company.address.address_street_2 ?? ''
    formData.address.country_id = company.address.country_id
    formData.address.state = company.address.state ?? ''
    formData.address.city = company.address.city ?? ''
    formData.address.phone = company.address.phone ?? ''
    formData.address.zip = company.address.zip ?? ''
  }

  isLoading.value = false
})

async function searchUsers(query: string): Promise<OwnerOption[]> {
  const { data } = await client.get(API.SEARCH, {
    params: {
      search: query,
      type: 'User',
    },
  })

  return (data.users as Array<{ id: number; name: string; email: string }>).map((user) => ({
    id: user.id,
    name: `${user.name} (${user.email})`,
    email: user.email,
  }))
}

function onOwnerSelect(option: OwnerOption): void {
  formData.owner_id = option
}

async function submitForm(): Promise<void> {
  v$.value.$touch()

  if (v$.value.$invalid) {
    return
  }

  isSaving.value = true

  await adminStore.updateCompany(route.params.id as string, {
    name: formData.name,
    owner_id: formData.owner_id?.id ?? 0,
    vat_id: formData.vat_id,
    tax_id: formData.tax_id,
    address: formData.address,
  })

  isSaving.value = false

  router.push({ name: 'admin.companies.index' })
}
</script>
