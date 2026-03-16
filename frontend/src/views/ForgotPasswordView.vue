<script setup lang="ts">
import { ref, reactive } from 'vue'
import api from '@/lib/axios'
import type { AxiosError } from 'axios'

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
      <h1 class="mb-6 text-center text-2xl font-semibold text-gray-900">Forgot password</h1>

      <div v-if="successMessage" class="mb-4 rounded-md bg-green-50 p-4 text-sm text-green-700">
        {{ successMessage }}
      </div>

      <form class="space-y-4 rounded-lg bg-white p-6 shadow-sm" @submit.prevent="handleSubmit">
        <!-- Email -->
        <div>
          <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
          <input
            id="email"
            v-model="form.email"
            type="email"
            autocomplete="email"
            required
            class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
          />
          <p v-if="errors.email" class="mt-1 text-sm text-red-600">{{ errors.email[0] }}</p>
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
          {{ loading ? 'Sending...' : 'Send reset link' }}
        </button>
      </form>

      <p class="mt-4 text-center text-sm text-gray-600">
        <RouterLink to="/login" class="font-medium text-indigo-600 hover:text-indigo-500">Back to login</RouterLink>
      </p>
    </div>
  </div>
</template>
