<script setup lang="ts">
import { ref, reactive, computed } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/lib/axios'
import AuthFormLayout from '@/components/AuthFormLayout.vue'
import FormInput from '@/components/FormInput.vue'
import FormButton from '@/components/FormButton.vue'
import { extractFormErrors } from '@/composables/useFormErrors'
import { isValidResetParams } from '@/lib/validation'
import { ROUTES } from '@/router/routes'

const route = useRoute()

const token = computed(() => String(route.query.token ?? '').trim())
const email = computed(() => String(route.query.email ?? '').trim())
const missingParams = computed(() => !isValidResetParams(token.value, email.value))

const form = reactive({
  password: '',
  password_confirmation: '',
})

const errors = ref<Record<string, string[]>>({})
const loading = ref(false)
const successMessage = ref('')

async function handleSubmit() {
  errors.value = {}
  successMessage.value = ''
  loading.value = true

  try {
    await api.post('/reset-password', {
      token: token.value,
      email: email.value,
      password: form.password,
      password_confirmation: form.password_confirmation,
    })
    successMessage.value = 'Your password has been reset successfully.'
    form.password = ''
    form.password_confirmation = ''
  } catch (e) {
    const formErrors = extractFormErrors(e)
    if (formErrors) errors.value = formErrors
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <AuthFormLayout
    title="Reset password"
    footer-text="Back to "
    :footer-link="{ to: ROUTES.LOGIN, label: 'login' }"
  >
    <!-- Invalid or missing token/email -->
    <div v-if="missingParams" class="rounded-md bg-red-50 p-4 text-sm text-red-700">
      Invalid password reset link. Please request a new one.
    </div>

    <template v-else>
      <div v-if="successMessage" class="mb-4 rounded-md bg-green-50 p-4 text-sm text-green-700">
        {{ successMessage }}
        <RouterLink :to="ROUTES.LOGIN" class="font-medium text-green-800 underline hover:text-green-900">Go to login</RouterLink>
      </div>

      <form v-if="!successMessage" class="space-y-4 rounded-lg bg-white p-6 shadow-sm" @submit.prevent="handleSubmit">
        <FormInput
          id="email"
          :model-value="email"
          type="email"
          label="Email"
          readonly
          :error="errors.email"
        />
        <FormInput
          id="password"
          v-model="form.password"
          type="password"
          label="New password"
          autocomplete="new-password"
          required
          :error="errors.password"
        />
        <FormInput
          id="password_confirmation"
          v-model="form.password_confirmation"
          type="password"
          label="Confirm password"
          autocomplete="new-password"
          required
        />

        <FormButton type="submit" :disabled="loading" :loading="loading" label="Reset password" loading-label="Resetting..." />
      </form>
    </template>
  </AuthFormLayout>
</template>
