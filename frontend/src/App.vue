<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import AppLayout from '@/components/AppLayout.vue'
import ToastNotification from '@/components/ToastNotification.vue'

const route = useRoute()
const auth = useAuthStore()

const showLayout = computed(() => {
  return auth.isAuthenticated && !route.meta.guest
})
</script>

<template>
  <ToastNotification />
  <AppLayout v-if="showLayout">
    <RouterView />
  </AppLayout>
  <RouterView v-else />
</template>
