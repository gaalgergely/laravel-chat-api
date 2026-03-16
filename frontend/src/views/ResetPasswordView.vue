<script setup lang="ts">
import { ref, reactive, computed } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/lib/axios'
import type { AxiosError } from 'axios'

const route = useRoute()

const token = computed(() => (route.query.token as string) || '')
const email = computed(() => (route.query.email as string) || '')
const missingParams = computed(() => !token.value || !email.value)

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
    const err = e as AxiosError<{ errors?: Record<string, string[]> }>
    if (err.response?.status === 422 && err.response.data?.errors) {
      errors.value = err.response.data.errors
    }
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="flex min-h-screen items-center justify-center bg-gray-50 px-4">
    <div class="w-full max-w-md">
      <h1 class="mb-6 text-center text-2xl font-semibold text-gray-900">Reset password</h1>

      <!-- Missing token or email -->
      <div v-if="missingParams" class="rounded-md bg-red-50 p-4 text-sm text-red-700">
        Invalid password reset link. Please request a new one.
      </div>

      <template v-else>
        <div v-if="successMessage" class="mb-4 rounded-md bg-green-50 p-4 text-sm text-green-700">
          {{ successMessage }}
          <RouterLink to="/login" class="font-medium text-green-800 underline hover:text-green-900">Go to login</RouterLink>
        </div>

        <form v-if="!successMessage" class="space-y-4 rounded-lg bg-white p-6 shadow-sm" @submit.prevent="handleSubmit">
          <!-- Email (read-only) -->
          <div>
            <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
            <input
              id="email"
              :value="email"
              type="email"
              readonly
              class="mt-1 block w-full rounded-md border border-gray-300 bg-gray-100 px-3 py-2 text-sm text-gray-500 shadow-sm"
            />
            <p v-if="errors.email" class="mt-1 text-sm text-red-600">{{ errors.email[0] }}</p>
          </div>

          <!-- Password -->
          <div>
            <label for="password" class="block text-sm font-medium text-gray-700">New password</label>
            <input
              id="password"
              v-model="form.password"
              type="password"
              autocomplete="new-password"
              required
              class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
            />
            <p v-if="errors.password" class="mt-1 text-sm text-red-600">{{ errors.password[0] }}</p>
          </div>

          <!-- Password Confirmation -->
          <div>
            <label for="password_confirmation" class="block text-sm font-medium text-gray-700">Confirm password</label>
            <input
              id="password_confirmation"
              v-model="form.password_confirmation"
              type="password"
              autocomplete="new-password"
              required
              class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
            />
          </div>

          <!-- Submit -->
          <button
            type="submit"
            :disabled="loading"
            class="flex w-full items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
          >
            <svg v-if="loading" class="mr-2 h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
            </svg>
            {{ loading ? 'Resetting...' : 'Reset password' }}
          </button>
        </form>
      </template>

      <p class="mt-4 text-center text-sm text-gray-600">
        <RouterLink to="/login" class="font-medium text-indigo-600 hover:text-indigo-500">Back to login</RouterLink>
      </p>
    </div>
  </div>
</template>
