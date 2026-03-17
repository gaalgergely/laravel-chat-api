<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import { useUserStore } from '@/stores/users'
import { useFriendStore } from '@/stores/friends'
const userStore = useUserStore()
const friendStore = useFriendStore()

const loading = ref(false)
const searchQuery = ref(userStore.nameFilter)
const sendingTo = ref<number | null>(null)
const sentIds = ref<Set<number>>(new Set())
let debounceTimer: ReturnType<typeof setTimeout> | null = null

async function loadUsers(page = 1) {
  loading.value = true
  try {
    await userStore.fetchUsers(page, 15, searchQuery.value || undefined)
  } finally {
    loading.value = false
  }
}

function onSearchInput() {
  if (debounceTimer) clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    userStore.nameFilter = searchQuery.value
    loadUsers(1)
  }, 300)
}

function isFriend(userId: number): boolean {
  return friendStore.friends.some((f) => f.id === userId)
}

function hasPendingRequest(userId: number): boolean {
  return sentIds.value.has(userId)
}

function isFriendOrPending(userId: number): boolean {
  return isFriend(userId) || hasPendingRequest(userId)
}

async function handleSendRequest(userId: number) {
  sendingTo.value = userId
  try {
    await friendStore.sendFriendRequest(userId)
    sentIds.value.add(userId)
  } catch (e) {
    if ((e as { response?: { status?: number } })?.response?.status === 409) {
      sentIds.value.add(userId)
    }
  } finally {
    sendingTo.value = null
  }
}

onMounted(async () => {
  await Promise.all([loadUsers(), friendStore.fetchFriends(), friendStore.fetchFriendRequests()])
})

onUnmounted(() => {
  if (debounceTimer) clearTimeout(debounceTimer)
})
</script>

<template>
  <div>
    <h1 class="mb-4 text-xl font-semibold text-gray-900">Users</h1>

    <!-- Search -->
    <div class="mb-4">
      <input
        v-model="searchQuery"
        type="text"
        placeholder="Search by name..."
        class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 sm:max-w-xs"
        @input="onSearchInput"
      />
    </div>

    <!-- Loading -->
    <div v-if="loading && !userStore.users.length" class="py-8 text-center text-sm text-gray-500">Loading users...</div>

    <!-- User list -->
    <div v-else-if="userStore.users.length" class="space-y-2">
      <div
        v-for="user in userStore.users"
        :key="user.id"
        class="flex items-center justify-between rounded-lg bg-white px-4 py-3 shadow-sm"
      >
        <div>
          <p class="text-sm font-medium text-gray-900">{{ user.name }}</p>
          <p class="text-xs text-gray-500">{{ user.email }}</p>
        </div>
        <button
          v-if="!isFriendOrPending(user.id)"
          type="button"
          :disabled="sendingTo === user.id"
          class="rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-medium text-white transition-colors hover:bg-indigo-700 disabled:opacity-50"
          @click="handleSendRequest(user.id)"
        >
          {{ sendingTo === user.id ? 'Sending...' : 'Send Friend Request' }}
        </button>
        <button
          v-else-if="hasPendingRequest(user.id)"
          type="button"
          disabled
          class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-500 disabled:cursor-not-allowed disabled:opacity-70"
        >
          Friend Request Pending
        </button>
        <span v-else class="text-xs text-gray-400">Already connected</span>
      </div>
    </div>

    <!-- Empty state -->
    <div v-else class="py-8 text-center text-sm text-gray-500">No users found.</div>

    <!-- Pagination -->
    <div v-if="userStore.pagination.last_page > 1" class="mt-4 flex items-center justify-center gap-2">
      <button
        type="button"
        :disabled="userStore.pagination.current_page <= 1"
        class="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50 disabled:opacity-50"
        @click="loadUsers(userStore.pagination.current_page - 1)"
      >
        Previous
      </button>
      <span class="text-sm text-gray-600">
        Page {{ userStore.pagination.current_page }} of {{ userStore.pagination.last_page }}
      </span>
      <button
        type="button"
        :disabled="userStore.pagination.current_page >= userStore.pagination.last_page"
        class="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50 disabled:opacity-50"
        @click="loadUsers(userStore.pagination.current_page + 1)"
      >
        Next
      </button>
    </div>
  </div>
</template>
