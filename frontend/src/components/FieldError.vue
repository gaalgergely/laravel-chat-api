<script setup lang="ts">
defineProps<{
  errors: Record<string, string[] | string>
  field: string
}>()

function getError(value: string | string[] | undefined): string | undefined {
  if (!value) return undefined
  return Array.isArray(value) ? value[0] : value
}
</script>

<template>
  <p v-if="getError(errors[field])" class="mt-1 text-sm text-red-600">
    {{ getError(errors[field]) }}
  </p>
</template>
