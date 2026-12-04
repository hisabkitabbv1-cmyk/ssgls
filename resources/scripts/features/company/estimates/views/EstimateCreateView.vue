<template>
  <BasePage class="relative estimate-create-page">
    <form @submit.prevent="submitForm">
      <BasePageHeader :help="$t('page_help.estimates')" :title="pageTitle">
        <BaseBreadcrumb>
          <BaseBreadcrumbItem :title="$t('general.home')" to="/admin/dashboard" />
          <BaseBreadcrumbItem
            :title="isQuotation ? $t('quotations.quotation', 2) : $t('estimates.estimate', 2)"
            :to="isQuotation ? '/admin/quotations' : '/admin/estimates'"
          />
          <BaseBreadcrumbItem
            v-if="isEdit"
            :title="isQuotation ? $t('quotations.edit_quotation') : $t('estimates.edit_estimate')"
            to="#"
            active
          />
          <BaseBreadcrumbItem
            v-else
            :title="isQuotation ? $t('quotations.new_quotation') : $t('estimates.new_estimate')"
            to="#"
            active
          />
        </BaseBreadcrumb>

        <!-- Phones get these in the bottom bar instead -->
        <template v-if="!isPhone" #actions>
          <ExtensionSlot name="entity" entity="estimate" area="actions:form" :context="extensionFormContext" />

          <router-link
            v-if="isEdit"
            :to="`/estimates/pdf/${estimateStore.newEstimate.unique_hash}`"
            target="_blank"
            class="inline-flex rounded-lg me-3"
          >
            <BaseButton tag="span" variant="primary-outline">
              <span class="flex">
                {{ $t('general.view_pdf') }}
              </span>
            </BaseButton>
          </router-link>

          <BaseButton
            :loading="isSaving"
            :disabled="isSaving"
            :content-loading="isLoadingContent"
            variant="primary"
            type="submit"
          >
            <template #left="slotProps">
              <BaseIcon
                v-if="!isSaving"
                :class="slotProps.class"
                name="ArrowDownOnSquareIcon"
              />
            </template>
            {{ saveLabel }}
          </BaseButton>
        </template>
      </BasePageHeader>

      <DocumentFormActionBar
        :total="estimateStore.getTotal"
        :hide-total="isQuotation"
        :currency="estimateStore.newEstimate.selectedCurrency"
        :save-label="saveLabel"
        :saving="isSaving"
        :loading="isLoadingContent"
        :pdf-url="isEdit ? `/estimates/pdf/${estimateStore.newEstimate.unique_hash}` : null"
      />

      <!-- Phones have no header actions, so module form actions get a row of their own, only when there are any -->
      <div v-if="isPhone && formActions.length" class="flex flex-wrap items-center gap-2 px-4 py-3 mt-3 border glass rounded-xl">
        <ExtensionSlot name="entity" entity="estimate" area="actions:form" :context="extensionFormContext" />
      </div>

      <!-- Select Customer & Basic Fields -->
      <EstimateBasicFields
        :v="v$"
        :is-loading="isLoadingContent"
        :is-edit="isEdit"
        :is-quotation="isQuotation"
      />

      <BaseScrollPane>
        <!-- Hisabkitabb feature v1 — a quotation swaps the line-items table
             for the station rate card. Its subject, validity and terms live
             in the document's Notes, which every new quotation starts with. -->
        <QuotationItemsTable v-if="isQuotation" :is-loading="isLoadingContent" />

        <!-- Estimate Items -->
        <DocumentItemsTable
          v-else
          :currency="estimateStore.newEstimate.selectedCurrency"
          :is-loading="isLoadingContent"
          :item-validation-scope="estimateValidationScope"
          :tax-included-setting="companyStore.selectedCompanySettings.tax_included"
          :store="estimateStore"
          store-prop="newEstimate"
        />

        <ExtensionSlot name="entity" entity="estimate" area="formSections" :context="extensionFormContext" />

        <!-- Estimate Footer Section -->
        <div
          class="block estimate-foot lg:flex lg:justify-between lg:items-start"
          :class="isQuotation ? '' : 'mt-10'"
        >
          <div class="relative w-full lg:w-1/2">
            <!-- Estimate Custom Notes -->
            <DocumentNotes
              :store="estimateStore"
              store-prop="newEstimate"
              :fields="estimateNoteFieldList"
              :type="isQuotation ? 'Quotation' : 'Estimate'"
            />

            <!-- Estimate Template Button -->
            <TemplateSelectButton
              :store="estimateStore"
              store-prop="newEstimate"
              :is-mark-as-default="isMarkAsDefault"
            />
            <SelectTemplateModal />
          </div>

          <!-- Hisabkitabb feature v1 — a quotation is a rate card; it has no
               billable totals to show. -->
          <DocumentTotals
            v-if="!isQuotation"
            :currency="estimateStore.newEstimate.selectedCurrency"
            :is-loading="isLoadingContent"
            :store="estimateStore"
            store-prop="newEstimate"
            tax-popup-type="estimate"
          />
        </div>
      </BaseScrollPane>
    </form>
  </BasePage>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import cloneDeep from 'lodash/cloneDeep'
import {
  required,
  maxLength,
  helpers,
  requiredIf,
  decimal,
} from '@vuelidate/validators'
import useVuelidate from '@vuelidate/core'
import { useEstimateStore } from '../store'
import { useCompanyStore } from '@/scripts/stores/company.store'
import { useNotificationStore } from '@/scripts/stores/notification.store'
import { useBreakpoints } from '@/scripts/composables/use-breakpoints'
import {
  handleApiError,
  getErrorTranslationKey,
} from '@/scripts/utils/error-handling'
import EstimateBasicFields from '../components/EstimateBasicFields.vue'
// Hisabkitabb feature v1 — the quotation form's rate card.
import QuotationItemsTable from '../components/QuotationItemsTable.vue'
import ExtensionSlot from '@/scripts/extensions/ExtensionSlot.vue'
import { useEntityContributions } from '@/scripts/extensions/runtime'
import { currencyCodeOf, entityFormContext } from '@/scripts/extensions/records'
import { useEntitySaveHooks } from '@/scripts/composables/use-entity-save-hooks'
import {
  DocumentItemsTable,
  DocumentFormActionBar,
  DocumentTotals,
  DocumentNotes,
  TemplateSelectButton,
  SelectTemplateModal,
} from '../../../shared/document-form'

const estimateStore = useEstimateStore()
const companyStore = useCompanyStore()
const notificationStore = useNotificationStore()
const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const { isPhone } = useBreakpoints()

const estimateValidationScope = 'newEstimate'
const isSaving = ref<boolean>(false)
const isMarkAsDefault = ref<boolean>(false)

const estimateNoteFieldList = ref<string[]>(['customer', 'company', 'estimate'])

const isLoadingContent = computed<boolean>(
  () => estimateStore.isFetchingInitialSettings,
)

const pageTitle = computed<string>(() => {
  if (isQuotation.value) {
    return isEdit.value
      ? t('quotations.edit_quotation')
      : t('quotations.new_quotation')
  }

  return isEdit.value ? t('estimates.edit_estimate') : t('estimates.new_estimate')
})

// Hisabkitabb feature v1 — a quotation is an estimate carrying the quotation
// template; its routes (or a ?template= link) switch the form.
const isQuotation = computed<boolean>(() =>
  String(route.name ?? '').startsWith('quotations.')
  || route.meta.template === 'quotation'
  || route.query.template === 'quotation',
)

const saveLabel = computed<string>(() =>
  isQuotation.value ? t('quotations.save_quotation') : t('estimates.save_estimate'),
)

const isEdit = computed<boolean>(() =>
  route.name === 'estimates.edit' || route.name === 'quotations.edit',
)

/** Module form actions, sections and save hooks; see registerEntityFormSection / registerEntitySaveHook. */
const extensionFormContext = entityFormContext('estimate', {
  isEdit: () => isEdit.value,
  record: () => estimateStore.newEstimate,
  total: () => estimateStore.getTotal,
  currencyCode: () => currencyCodeOf(estimateStore.newEstimate.selectedCurrency),
  date: () => estimateStore.newEstimate.estimate_date || null,
  dueDate: () => estimateStore.newEstimate.expiry_date || null,
})
const formActions = useEntityContributions('actions:form', 'estimate')
const saveHooks = useEntitySaveHooks()

const rules = {
  estimate_date: {
    required: helpers.withMessage(t('validation.required'), required),
  },
  estimate_number: {
    required: helpers.withMessage(t('validation.required'), required),
  },
  reference_number: {
    maxLength: helpers.withMessage(t('validation.price_maxlength'), maxLength(255)),
  },
  customer_id: {
    required: helpers.withMessage(t('validation.required'), required),
  },
  exchange_rate: {
    required: requiredIf(() => estimateStore.showExchangeRate),
  },
}

const v$ = useVuelidate(
  rules,
  computed(() => estimateStore.newEstimate),
  { $scope: estimateValidationScope },
)

// Initialization
estimateStore.resetCurrentEstimate()
v$.value.$reset
estimateStore.fetchEstimateInitialSettings(
  isEdit.value,
  {
    id: route.params.id as string,
    // [Hisabkitabb feature v1] the quotation routes carry their document
    // kind into the store's number series and template choice.
    query: {
      ...(route.query as Record<string, string>),
      ...(isQuotation.value && !route.query.template ? { template: 'quotation' } : {}),
    },
  },
)

// [Hisabkitabb feature v1] a new quotation's terms — its subject, validity,
// payment and delivery terms — live in the document's Notes: every new
// quotation starts with the scaffold in place, ready to be filled in.
if (isQuotation.value && !isEdit.value) {
  estimateStore.newEstimate.notes = t('quotations.default_notes')
}

watch(
  () => estimateStore.newEstimate.customer,
  (newVal) => {
    if (newVal && (newVal as Record<string, unknown>).currency) {
      estimateStore.newEstimate.selectedCurrency = (
        newVal as Record<string, unknown>
      ).currency as Record<string, unknown>
    }
  },
)

async function submitForm(): Promise<void> {
  v$.value.$touch()

  if (v$.value.$invalid) {
    // The first invalid field, often the customer, takes focus on its own
    notificationStore.showNotification({ type: 'error', message: t('general.check_highlighted_fields') })
    return
  }

  isSaving.value = true

  try {
    const data: Record<string, unknown> = {
      ...cloneDeep(estimateStore.newEstimate),
      sub_total: Math.round(estimateStore.getSubTotal),
      total: Math.round(estimateStore.getTotal),
      tax: Math.round(estimateStore.getTotalTax),
    }

    const items = data.items as Array<Record<string, unknown>>
    if (data.discount_per_item === 'YES') {
      items.forEach((item, index) => {
        if (item.discount_type === 'fixed') {
          items[index].discount = Math.round((item.discount as number) * 100)
        }
      })
    } else {
      if (data.discount_type === 'fixed') {
        data.discount = Math.round((data.discount as number) * 100)
      }
    }

    const taxes = data.taxes as Array<Record<string, unknown>>
    if (data.tax_per_item !== 'YES' && taxes.length) {
      data.tax_type_ids = taxes.map((tax) => tax.tax_type_id)
    }

    const action = isEdit.value
      ? estimateStore.updateEstimate
      : estimateStore.addEstimate

    const res = await action(data)
    if (res.data.data) {
      // The estimate is saved; module hooks cannot fail the save (see useEntitySaveHooks).
      const handled = await saveHooks.run('estimate', res.data.data, extensionFormContext)
      if (!handled) {
        // [Hisabkitabb feature v1] a quotation lands on the quotations view.
        router.push(
          isQuotation.value
            ? `/admin/quotations/${res.data.data.id}/view`
            : `/admin/estimates/${res.data.data.id}/view`,
        )
      }
    }
  } catch (err: unknown) {
    const normalized = handleApiError(err)
    const translationKey = getErrorTranslationKey(normalized.message)

    notificationStore.showNotification({
      type: 'error',
      message: translationKey ? t(translationKey) : normalized.message,
    })
  } finally {
    isSaving.value = false
  }
}
</script>
