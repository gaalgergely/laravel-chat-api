<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useFriendStore } from '@/stores/friends'
import { useMessageStore } from '@/stores/messages'
import FieldError from '@/components/FieldError.vue'
import { extractFormErrors } from '@/composables/useFormErrors'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const friendStore = useFriendStore()
const messageStore = useMessageStore()

const selectedUserId = ref<number | null>(null)
const messageBody = ref('')
const sending = ref(false)
const loadingMessages = ref(false)
const loadingMore = ref(false)
const errors = ref<Record<string, string[]>>({})
const sidebarOpen = ref(false)

const selectedFriend = computed(() =>
  friendStore.friends.find((f) => f.id === selectedUserId.value) ?? null
)

const messages = computed(() =>
  selectedUserId.value ? messageStore.conversations[selectedUserId.value] ?? [] : []
)

const messagePagination = computed(() =>
  selectedUserId.value ? messageStore.pagination[selectedUserId.value] : null
)

const canLoadMore = computed(() => {
  const p = messagePagination.value
  return p ? p.current_page < p.last_page : false
})

function formatTime(dateStr: string): string {
  const d = new Date(dateStr)
  return d.toLocaleString(undefined, { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })
}

function senderName(senderId: number): string {
  if (senderId === auth.user?.id) return 'You'
  return selectedFriend.value?.name ?? 'Unknown'
}

const messagesWithDisplay = computed(() =>
  messages.value.map((msg) => ({
    ...msg,
    formattedTime: formatTime(msg.created_at),
    displayName: senderName(msg.sender_id),
  }))
)

async function selectFriend(userId: number) {
  selectedUserId.value = userId
  sidebarOpen.value = false
  router.replace({ params: { userId: String(userId) } })
  loadingMessages.value = true
  try {
    await messageStore.fetchMessages(userId, 1)
  } finally {
    loadingMessages.value = false
  }
}

async function handleSend() {
  if (!selectedUserId.value || !messageBody.value.trim()) return
  sending.value = true
  errors.value = {}
  try {
    await messageStore.sendMessage(selectedUserId.value, messageBody.value)
    messageBody.value = ''
  } catch (e) {
    const formErrors = extractFormErrors(e)
    if (formErrors) errors.value = formErrors
  } finally {
    sending.value = false
  }
}

async function handleLoadMore() {
  if (!selectedUserId.value || !canLoadMore.value) return
  loadingMore.value = true
  try {
    const nextPage = (messagePagination.value?.current_page ?? 0) + 1
    await messageStore.fetchMessages(selectedUserId.value, nextPage)
  } finally {
    loadingMore.value = false
  }
}

function syncFromRoute() {
  const paramId = route.params.userId ? Number(route.params.userId) : null
  if (!paramId) {
    selectedUserId.value = null
  } else if (friendStore.friends.some((f) => f.id === paramId)) {
    if (selectedUserId.value !== paramId) {
      selectFriend(paramId)
    }
  } else {
    selectedUserId.value = null
  }
}

watch(
  () => route.params.userId,
  () => syncFromRoute(),
  { immediate: false }
)

onMounted(async () => {
  await friendStore.fetchFriends()
  syncFromRoute()
})
</script>

<template>
  <div class="flex h-[calc(100vh-5rem)] flex-col md:flex-row">
    <!-- Mobile sidebar toggle -->
    <button
      type="button"
      class="mb-2 flex items-center gap-1 rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-700 md:hidden"
      @click="sidebarOpen = !sidebarOpen"
    >
      <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0" />
      </svg>
      {{ selectedFriend ? selectedFriend.name : 'Select a friend' }}
    </button>

    <!-- Friend selector sidebar -->
    <aside
      :class="[
        'w-full shrink-0 overflow-y-auto rounded-lg bg-white shadow-sm md:block md:w-56 lg:w-64',
        sidebarOpen ? 'block' : 'hidden md:block',
      ]"
    >
      <div class="p-3">
        <h2 class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Friends</h2>
        <div v-if="!friendStore.friends.length" class="py-4 text-center text-sm text-gray-400">No friends yet</div>
        <button
          v-for="friend in friendStore.friends"
          :key="friend.id"
          type="button"
          :class="[
            'w-full rounded-md px-3 py-2 text-left text-sm transition-colors',
            selectedUserId === friend.id
              ? 'bg-indigo-50 font-medium text-indigo-700'
              : 'text-gray-700 hover:bg-gray-50',
          ]"
          @click="selectFriend(friend.id)"
        >
          {{ friend.name }}
        </button>
      </div>
    </aside>

    <!-- Chat area -->
    <div class="ml-0 flex min-w-0 flex-1 flex-col md:ml-4">
      <!-- No friend selected -->
      <div v-if="!selectedUserId" class="flex flex-1 items-center justify-center text-sm text-gray-400">
        Select a friend to start chatting
      </div>

      <template v-else>
        <!-- Chat header -->
        <div class="mb-2 rounded-lg bg-white px-4 py-3 shadow-sm">
          <p class="text-sm font-medium text-gray-900">{{ selectedFriend?.name }}</p>
        </div>

        <!-- Messages -->
        <div class="flex flex-1 flex-col-reverse overflow-y-auto rounded-lg bg-white p-4 shadow-sm">
          <div v-if="loadingMessages" class="py-8 text-center text-sm text-gray-400">Loading messages...</div>
          <template v-else>
            <div v-if="!messages.length" class="py-8 text-center text-sm text-gray-400">No messages yet. Say hi!</div>
            <div v-for="msg in messagesWithDisplay" :key="msg.id" class="mb-3">
              <div class="flex items-baseline gap-2">
                <span class="text-xs font-medium" :class="msg.sender_id === auth.user?.id ? 'text-indigo-600' : 'text-gray-900'">
                  {{ msg.displayName }}
                </span>
                <span class="text-xs text-gray-400">{{ msg.formattedTime }}</span>
              </div>
              <p class="mt-0.5 text-sm text-gray-700">{{ msg.body }}</p>
            </div>

            <!-- Load more -->
            <div v-if="canLoadMore" class="mb-3 text-center">
              <button
                type="button"
                :disabled="loadingMore"
                class="text-xs font-medium text-indigo-600 hover:text-indigo-500 disabled:opacity-50"
                @click="handleLoadMore"
              >
                {{ loadingMore ? 'Loading...' : 'Load older messages' }}
              </button>
            </div>
          </template>
        </div>

        <!-- Compose -->
        <form class="mt-2 flex gap-2" @submit.prevent="handleSend">
          <div class="flex-1">
            <input
              v-model="messageBody"
              type="text"
              placeholder="Type a message..."
              class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
            />
            <FieldError :errors="errors" field="body" />
          </div>
          <button
            type="submit"
            :disabled="sending || !messageBody.trim()"
            class="shrink-0 rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
          >
            {{ sending ? 'Sending...' : 'Send' }}
          </button>
        </form>
      </template>
    </div>
  </div>
</template>
