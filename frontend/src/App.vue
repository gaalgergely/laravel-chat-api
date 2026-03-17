<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AppLayout from '@/components/AppLayout.vue'
import ToastNotification from '@/components/ToastNotification.vue'

const route = useRoute()
const showLayout = computed(() => !route.meta.guest)
</script>

<template>
  <ToastNotification />
  <AppLayout v-if="showLayout">
    <RouterView />
  </AppLayout>
  <RouterView v-else />
</template>
