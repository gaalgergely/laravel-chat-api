<script setup lang="ts">
defineProps<{
  title: string
  footerText?: string
  footerLink?: { to: string; label: string }
}>()
</script>

<template>
  <div class="flex min-h-screen items-center justify-center bg-gray-50 px-4">
    <div class="w-full max-w-md">
      <h1 v-once class="mb-6 text-center text-2xl font-semibold text-gray-900">{{ title }}</h1>
      <slot />
      <p v-if="footerText && footerLink" class="mt-4 text-center text-sm text-gray-600">
        {{ footerText }}
        <RouterLink :to="footerLink.to" class="font-medium text-indigo-600 hover:text-indigo-500">
          {{ footerLink.label }}
        </RouterLink>
      </p>
    </div>
  </div>
</template>
