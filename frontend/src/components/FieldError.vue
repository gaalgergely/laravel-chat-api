<script setup lang="ts">
defineProps<{
  errors: Record<string, string[]>
  field: string
}>()
</script>

<template>
  <p v-if="errors[field]?.length" class="mt-1 text-sm text-red-600">
    {{ errors[field][0] }}
  </p>
</template>
