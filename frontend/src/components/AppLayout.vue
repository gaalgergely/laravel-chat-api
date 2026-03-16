<script setup lang="ts">
import { ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useNotificationStore } from '@/stores/notifications'
import { ROUTES } from '@/router/routes'

const auth = useAuthStore()
const notifications = useNotificationStore()
const mobileMenuOpen = ref(false)

const navLinks = [
  { to: ROUTES.USERS, label: 'Users' },
  { to: ROUTES.FRIENDS, label: 'Friends' },
  { to: ROUTES.MESSAGES, label: 'Messages' },
]

async function handleLogout() {
  try {
    await auth.logout()
  } catch {
    notifications.addToast('Failed to log out. Please try again.', 'error')
  }
}

function closeMobileMenu() {
  mobileMenuOpen.value = false
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <nav class="bg-white shadow-sm">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-14 items-center justify-between">
          <!-- Logo / Brand -->
          <div class="flex items-center gap-6">
            <span class="text-lg font-semibold text-gray-900">Chat</span>

            <!-- Desktop nav links -->
            <div class="hidden sm:flex sm:gap-4">
              <RouterLink
                v-for="link in navLinks"
                :key="link.to"
                :to="link.to"
                class="rounded-md px-3 py-1.5 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-100 hover:text-gray-900"
                active-class="bg-gray-100 text-gray-900"
              >
                {{ link.label }}
              </RouterLink>
            </div>
          </div>

          <!-- Desktop right side -->
          <div class="hidden items-center gap-4 sm:flex">
            <span class="text-sm text-gray-600">{{ auth.userName }}</span>
            <button
              type="button"
              class="rounded-md px-3 py-1.5 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-100 hover:text-gray-900"
              @click="handleLogout"
            >
              Logout
            </button>
          </div>

          <!-- Mobile menu button -->
          <button
            type="button"
            class="inline-flex items-center justify-center rounded-md p-2 text-gray-600 hover:bg-gray-100 hover:text-gray-900 sm:hidden"
            aria-label="Toggle navigation menu"
            @click="mobileMenuOpen = !mobileMenuOpen"
          >
            <svg v-if="!mobileMenuOpen" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
            </svg>
            <svg v-else class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
      </div>

      <!-- Mobile menu -->
      <div v-show="mobileMenuOpen" class="border-t border-gray-200 sm:hidden">
        <div class="space-y-1 px-4 py-3">
          <RouterLink
            v-for="link in navLinks"
            :key="link.to"
            :to="link.to"
            class="block rounded-md px-3 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-gray-900"
            active-class="bg-gray-100 text-gray-900"
            @click="closeMobileMenu"
          >
            {{ link.label }}
          </RouterLink>
        </div>
        <div class="border-t border-gray-200 px-4 py-3">
          <p class="text-sm text-gray-600">{{ auth.userName }}</p>
          <button
            type="button"
            class="mt-2 w-full rounded-md px-3 py-2 text-left text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-gray-900"
            @click="handleLogout"
          >
            Logout
          </button>
        </div>
      </div>
    </nav>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
      <slot />
    </main>
  </div>
</template>
