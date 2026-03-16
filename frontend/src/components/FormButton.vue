<script setup lang="ts">
import LoadingSpinner from '@/components/LoadingSpinner.vue'

defineProps<{
  type?: 'button' | 'submit'
  disabled?: boolean
  loading?: boolean
  loadingLabel?: string
  label: string
  class?: string
}>()
</script>

<template>
  <button
    :type="type ?? 'button'"
    :disabled="disabled"
    :class="[
      'flex w-full items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50',
      $props.class,
    ]"
  >
    <LoadingSpinner v-if="loading" class="mr-2" />
    {{ loading ? (loadingLabel ?? 'Loading...') : label }}
  </button>
</template>
