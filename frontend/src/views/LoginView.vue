<script setup lang="ts">
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import AuthFormLayout from '@/components/AuthFormLayout.vue'
import FormInput from '@/components/FormInput.vue'
import FormButton from '@/components/FormButton.vue'
import { extractErrorMessage } from '@/composables/useFormErrors'
import { ROUTES } from '@/router/routes'

const auth = useAuthStore()
const router = useRouter()

const form = reactive({
  email: '',
  password: '',
})

const errorMessage = ref('')
const loading = ref(false)

async function handleSubmit() {
  errorMessage.value = ''
  loading.value = true

  try {
    await auth.login(form)
    router.push(ROUTES.MESSAGES)
  } catch (e) {
    if ((e as { response?: { status?: number } })?.response?.status === 401) {
      errorMessage.value = extractErrorMessage(e, 'Invalid credentials.')
    }
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <AuthFormLayout
    title="Sign in"
    footer-text="Don't have an account?"
    :footer-link="{ to: ROUTES.REGISTER, label: 'Register' }"
  >
    <div v-if="errorMessage" class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-700">
      {{ errorMessage }}
    </div>

    <form class="space-y-4 rounded-lg bg-white p-6 shadow-sm" @submit.prevent="handleSubmit">
      <FormInput
        id="email"
        v-model="form.email"
        type="email"
        label="Email"
        autocomplete="email"
        required
      />
      <FormInput
        id="password"
        v-model="form.password"
        type="password"
        label="Password"
        autocomplete="current-password"
        required
      />

      <div class="text-right">
        <RouterLink :to="ROUTES.FORGOT_PASSWORD" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
          Forgot password?
        </RouterLink>
      </div>

      <FormButton type="submit" :disabled="loading" :loading="loading" label="Sign in" loading-label="Signing in..." />
    </form>
  </AuthFormLayout>
</template>
