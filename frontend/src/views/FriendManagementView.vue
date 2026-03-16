<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useFriendStore } from '@/stores/friends'
import type { AxiosError } from 'axios'

const friendStore = useFriendStore()

const loading = ref(false)
const errorMessage = ref('')
const processingId = ref<number | null>(null)

async function load() {
  loading.value = true
  try {
    await Promise.all([friendStore.fetchFriends(), friendStore.fetchFriendRequests()])
  } finally {
    loading.value = false
  }
}

function showError(e: unknown) {
  const err = e as AxiosError<{ message?: string }>
  errorMessage.value = err.response?.data?.message || 'Something went wrong. Please try again.'
  setTimeout(() => { errorMessage.value = '' }, 5000)
}

async function handleAccept(id: number) {
  processingId.value = id
  try {
    await friendStore.acceptRequest(id)
    await friendStore.fetchFriends()
  } catch (e) {
    showError(e)
  } finally {
    processingId.value = null
  }
}

async function handleDecline(id: number) {
  processingId.value = id
  try {
    await friendStore.declineRequest(id)
  } catch (e) {
    showError(e)
  } finally {
    processingId.value = null
  }
}

async function handleRemove(userId: number) {
  processingId.value = userId
  try {
    await friendStore.removeFriend(userId)
  } catch (e) {
    showError(e)
  } finally {
    processingId.value = null
  }
}

onMounted(load)
</script>

<template>
  <div>
    <h1 class="mb-4 text-xl font-semibold text-gray-900">Friends</h1>

    <!-- Error notification -->
    <div v-if="errorMessage" class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700">
      {{ errorMessage }}
    </div>

    <div v-if="loading" class="py-8 text-center text-sm text-gray-500">Loading...</div>

    <template v-else>
      <!-- Pending Friend Requests -->
      <section v-if="friendStore.friendRequests.length" class="mb-6">
        <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-gray-500">Pending Requests</h2>
        <div class="space-y-2">
          <div
            v-for="request in friendStore.friendRequests"
            :key="request.id"
            class="flex items-center justify-between rounded-lg bg-white px-4 py-3 shadow-sm"
          >
            <div>
              <p class="text-sm font-medium text-gray-900">{{ request.sender.name }}</p>
              <p class="text-xs text-gray-500">{{ request.sender.email }}</p>
            </div>
            <div class="flex gap-2">
              <button
                type="button"
                :disabled="processingId === request.id"
                class="rounded-md bg-green-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-green-700 disabled:opacity-50"
                @click="handleAccept(request.id)"
              >
                Accept
              </button>
              <button
                type="button"
                :disabled="processingId === request.id"
                class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                @click="handleDecline(request.id)"
              >
                Decline
              </button>
            </div>
          </div>
        </div>
      </section>

      <!-- Friends List -->
      <section>
        <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-gray-500">My Friends</h2>
        <div v-if="friendStore.friends.length" class="space-y-2">
          <div
            v-for="friend in friendStore.friends"
            :key="friend.id"
            class="flex items-center justify-between rounded-lg bg-white px-4 py-3 shadow-sm"
          >
            <div>
              <p class="text-sm font-medium text-gray-900">{{ friend.name }}</p>
              <p class="text-xs text-gray-500">{{ friend.email }}</p>
            </div>
            <button
              type="button"
              :disabled="processingId === friend.id"
              class="rounded-md border border-red-300 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-50 disabled:opacity-50"
              @click="handleRemove(friend.id)"
            >
              Remove
            </button>
          </div>
        </div>
        <p v-else class="py-4 text-center text-sm text-gray-500">No friends yet.</p>
      </section>
    </template>
  </div>
</template>
