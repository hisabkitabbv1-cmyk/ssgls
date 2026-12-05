<template>
  <BasePage v-if="!isLoading">
    <form class="flex flex-col gap-4 md:gap-5" @submit.prevent="submitForm">
      <BasePageHeader :title="$t('members.edit_member')" phone-actions="bar">
        <BaseBreadcrumb>
          <BaseBreadcrumbItem :title="$t('general.home')" to="/admin/dashboard" />
          <BaseBreadcrumbItem :title="$t('members.title')" to="/admin/members" />
          <BaseBreadcrumbItem :title="$t('members.edit_member')" to="#" active />
        </BaseBreadcrumb>

        <template #actions>
          <BaseButton
            type="submit"
            :loading="isSaving"
            :disabled="isSaving"
          >
            <template #left="slotProps">
              <BaseIcon v-if="!isSaving" name="ArrowDownOnSquareIcon" :class="slotProps.class" />
            </template>
            {{ $t('members.update_member') }}
          </BaseButton>
        </template>
      </BasePageHeader>

      <BaseCard container-class="p-4 md:p-5">
        <BaseInputGrid>
          <BaseInputGroup
            :label="$t('members.name')"
            :error="v$.name.$error && v$.name.$errors[0]?.$message"
            required
          >
            <BaseInput
              v-model.trim="formData.name"
              type="text"
              name="name"
              :invalid="v$.name.$error"
              @blur="v$.name.$touch()"
            />
          </BaseInputGroup>

          <BaseInputGroup
            :label="$t('members.email')"
            :error="v$.email.$error && v$.email.$errors[0]?.$message"
            required
          >
            <BaseInput
              v-model.trim="formData.email"
              type="email"
              name="email"
              :invalid="v$.email.$error"
              @blur="v$.email.$touch()"
            />
          </BaseInputGroup>

          <BaseInputGroup :label="$t('members.phone')">
            <BaseInput
              v-model.trim="formData.phone"
              type="text"
              name="phone"
            />
          </BaseInputGroup>

          <BaseInputGroup
            :label="$t('members.password')"
            :error="v$.password.$error && v$.password.$errors[0]?.$message"
          >
            <BaseInput
              v-model="formData.password"
              type="password"
              name="password"
              revealable
              autocomplete="new-password"
              :invalid="v$.password.$error"
              @blur="v$.password.$touch()"
            />
          </BaseInputGroup>

          <BaseInputGroup
            :label="$t('members.role')"
            :error="v$.role.$error && v$.role.$errors[0]?.$message"
            required
          >
            <BaseMultiselect
              v-model="formData.role"
              :options="memberStore.roles"
              label="title"
              value-prop="name"
              track-by="title"
              :searchable="true"
              :can-deselect="false"
              :disabled="isCompanyOwner"
              :placeholder="$t('members.select_role')"
            />
          </BaseInputGroup>
        </BaseInputGrid>
      </BaseCard>
    </form>
  </BasePage>

  <BaseGlobalLoader v-else />
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { helpers, required, email, minLength } from '@vuelidate/validators'
import { useVuelidate } from '@vuelidate/core'
import { useMemberStore } from '../store'
import { useCompanyStore } from '@/scripts/stores/company.store'
import { useUserStore } from '@/scripts/stores/user.store'
import type { UpdateMemberPayload } from '@/scripts/api/services/member.service'

interface MemberEditForm {
  name: string
  email: string
  phone: string
  password: string
  role: string | null
}

const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const memberStore = useMemberStore()
const companyStore = useCompanyStore()
const userStore = useUserStore()

const isLoading = ref<boolean>(true)
const isSaving = ref<boolean>(false)
const memberId = computed<number>(() => Number(route.params.id))
const existingOwnedMemberships = ref<Array<{ id: number; role: string }>>([])

const formData = reactive<MemberEditForm>({
  name: '',
  email: '',
  phone: '',
  password: '',
  role: null,
})

const isCompanyOwner = computed<boolean>(
  () => companyStore.selectedCompany?.owner_id === memberId.value
)

const rules = computed(() => ({
  name: {
    required: helpers.withMessage(t('validation.required'), required),
  },
  email: {
    required: helpers.withMessage(t('validation.required'), required),
    email: helpers.withMessage(t('validation.email_incorrect'), email),
  },
  password: {
    minLength: helpers.withMessage(
      t('validation.password_min_length', { count: 8 }),
      minLength(8)
    ),
  },
  role: {
    required: helpers.withMessage(t('validation.required'), required),
  },
}))

const v$ = useVuelidate(
  rules,
  computed(() => formData)
)

onMounted(async () => {
  try {
    await memberStore.fetchRoles()
    const user = await memberStore.fetchUser(memberId.value)

    formData.name = user.name ?? ''
    formData.email = user.email ?? ''
    formData.phone = user.phone ?? ''

    const activeCompanyId = companyStore.selectedCompany?.id
    const activeRole =
      user.roles?.find((role) => role.scope === activeCompanyId)?.name ??
      user.roles?.[0]?.name ??
      null
    formData.role = activeRole

    // Preserve any other memberships in companies owned by the current caller
    // so saving an edit in this company does not detach them elsewhere.
    const callerId = userStore.currentUser?.id
    existingOwnedMemberships.value = (user.companies ?? [])
      .filter((company) => company.id !== activeCompanyId && company.owner_id === callerId)
      .map((company) => ({
        id: company.id,
        role: user.roles?.find((role) => role.scope === company.id)?.name ?? '',
      }))
      .filter((entry) => entry.role !== '')
  } finally {
    isLoading.value = false
  }
})

async function submitForm(): Promise<void> {
  v$.value.$touch()
  if (v$.value.$invalid || !companyStore.selectedCompany || !formData.role) {
    return
  }

  isSaving.value = true

  const payload: UpdateMemberPayload & { id: number } = {
    id: memberId.value,
    name: formData.name,
    email: formData.email,
    phone: formData.phone || null,
    companies: [
      { id: companyStore.selectedCompany.id, role: formData.role },
      ...existingOwnedMemberships.value,
    ],
  }

  if (formData.password) {
    payload.password = formData.password
  }

  try {
    await memberStore.updateUser(payload)
    router.push('/admin/members')
  } catch {
    // Error notification handled in memberStore.updateUser
  } finally {
    isSaving.value = false
  }
}
</script>
