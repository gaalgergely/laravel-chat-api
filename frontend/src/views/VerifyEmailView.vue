<script setup lang="ts">
import { ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useNotificationStore } from '@/stores/notifications'
import FormButton from '@/components/FormButton.vue'

const auth = useAuthStore()
const notifications = useNotificationStore()

const loading = ref(false)
const successMessage = ref('')
const errorMessage = ref('')

async function handleResend() {
  loading.value = true
  successMessage.value = ''
  errorMessage.value = ''

  try {
    await auth.resendVerification()
    successMessage.value = 'A new verification link has been sent to your email.'
  } catch {
    errorMessage.value = 'Failed to send verification email. Please try again.'
    notifications.addToast('Failed to send verification email. Please try again.', 'error')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="flex min-h-screen items-center justify-center bg-gray-50 px-4">
    <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-sm text-center">
      <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-indigo-100">
        <svg class="h-6 w-6 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
        </svg>
      </div>

      <h1 v-once class="mb-2 text-xl font-semibold text-gray-900">Verify your email</h1>
      <p v-once class="mb-6 text-sm text-gray-600">
        We've sent a verification link to your email address. Please check your inbox and click the link to activate your account.
      </p>

      <div v-if="successMessage" class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">
        {{ successMessage }}
      </div>

      <div v-if="errorMessage" class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700">
        {{ errorMessage }}
      </div>

      <FormButton
        type="button"
        :disabled="loading"
        :loading="loading"
        label="Resend verification email"
        loading-label="Sending..."
        @click="handleResend"
      />
    </div>
  </div>
</template>
