<script setup lang="ts">
import { ref, reactive } from 'vue'
import api from '@/lib/axios'
import AuthFormLayout from '@/components/AuthFormLayout.vue'
import FormInput from '@/components/FormInput.vue'
import FormButton from '@/components/FormButton.vue'
import { extractFormErrors } from '@/composables/useFormErrors'
import { ROUTES } from '@/router/routes'

const form = reactive({
  email: '',
})

const errors = ref<Record<string, string[]>>({})
const loading = ref(false)
const successMessage = ref('')

async function handleSubmit() {
  errors.value = {}
  successMessage.value = ''
  loading.value = true

  try {
    await api.post('/forgot-password', form)
    successMessage.value = 'If an account exists for that email, a password reset link has been sent.'
    form.email = ''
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
    title="Forgot password"
    footer-text="Back to "
    :footer-link="{ to: ROUTES.LOGIN, label: 'login' }"
  >
    <div v-if="successMessage" class="mb-4 rounded-md bg-green-50 p-4 text-sm text-green-700">
      {{ successMessage }}
    </div>

    <form class="space-y-4 rounded-lg bg-white p-6 shadow-sm" @submit.prevent="handleSubmit">
      <FormInput
        id="email"
        v-model="form.email"
        type="email"
        label="Email"
        autocomplete="email"
        required
        :error="errors.email"
      />

      <FormButton type="submit" :disabled="loading" :loading="loading" label="Send reset link" loading-label="Sending..." />
    </form>
  </AuthFormLayout>
</template>
