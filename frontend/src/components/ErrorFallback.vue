<script setup lang="ts">
defineProps<{
  message?: string
}>()

function reload() {
  window.location.reload()
}
</script>

<template>
  <div class="flex min-h-screen items-center justify-center bg-gray-50 px-4">
    <div class="text-center">
      <p class="text-lg font-medium text-gray-900">Something went wrong</p>
      <p class="mt-2 text-sm text-gray-600">{{ message || 'An unexpected error occurred.' }}</p>
      <button
        type="button"
        class="mt-4 rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800"
        @click="reload"
      >
        Reload page
      </button>
    </div>
  </div>
</template>
