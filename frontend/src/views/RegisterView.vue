<script setup lang="ts">
import { ref, reactive } from 'vue'
import { useAuthStore } from '@/stores/auth'
import AuthFormLayout from '@/components/AuthFormLayout.vue'
import FormInput from '@/components/FormInput.vue'
import FormButton from '@/components/FormButton.vue'
import { extractFormErrors } from '@/composables/useFormErrors'
import { ROUTES } from '@/router/routes'

const auth = useAuthStore()

const form = reactive({
  name: '',
  email: '',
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
    await auth.register(form)
    successMessage.value = 'Registration successful! Please check your email to verify your account.'
    form.name = ''
    form.email = ''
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
    title="Create an account"
    footer-text="Already have an account?"
    :footer-link="{ to: ROUTES.LOGIN, label: 'Sign in' }"
  >
    <div v-if="successMessage" class="mb-4 rounded-md bg-green-50 p-4 text-sm text-green-700">
      {{ successMessage }}
    </div>

    <form class="space-y-4 rounded-lg bg-white p-6 shadow-sm" @submit.prevent="handleSubmit">
      <FormInput
        id="name"
        v-model="form.name"
        type="text"
        label="Name"
        autocomplete="name"
        required
        :error="errors.name"
      />
      <FormInput
        id="email"
        v-model="form.email"
        type="email"
        label="Email"
        autocomplete="email"
        required
        :error="errors.email"
      />
      <FormInput
        id="password"
        v-model="form.password"
        type="password"
        label="Password"
        autocomplete="new-password"
        required
        :error="errors.password"
      />
      <FormInput
        id="password_confirmation"
        v-model="form.password_confirmation"
        type="password"
        label="Confirm Password"
        autocomplete="new-password"
        required
      />

      <FormButton type="submit" :disabled="loading" :loading="loading" label="Register" loading-label="Registering..." />
    </form>
  </AuthFormLayout>
</template>
