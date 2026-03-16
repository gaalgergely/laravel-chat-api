<script setup lang="ts">
import { useNotificationStore } from '@/stores/notifications'

const notifications = useNotificationStore()
</script>

<template>
  <div class="fixed top-4 right-4 z-50 flex flex-col gap-2 max-w-sm w-full pointer-events-none">
    <TransitionGroup name="toast">
      <div
        v-for="toast in notifications.toasts"
        :key="toast.id"
        class="pointer-events-auto rounded-lg px-4 py-3 shadow-lg text-white text-sm flex items-start gap-2"
        :class="{
          'bg-red-600': toast.type === 'error',
          'bg-green-600': toast.type === 'success',
          'bg-yellow-600': toast.type === 'warning',
        }"
        role="alert"
      >
        <span class="flex-1">{{ toast.message }}</span>
        <button
          class="shrink-0 text-white/80 hover:text-white"
          aria-label="Dismiss notification"
          @click="notifications.removeToast(toast.id)"
        >
          ✕
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>

<style scoped>
.toast-enter-active {
  transition: all 0.3s ease-out;
}
.toast-leave-active {
  transition: all 0.2s ease-in;
}
.toast-enter-from {
  opacity: 0;
  transform: translateX(1rem);
}
.toast-leave-to {
  opacity: 0;
  transform: translateX(1rem);
}
</style>
