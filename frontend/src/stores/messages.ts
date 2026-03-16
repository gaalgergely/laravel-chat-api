import { shallowRef } from 'vue'
import { defineStore } from 'pinia'
import api from '@/lib/axios'
import type { Message, PaginationMeta } from '@/types'

export const useMessageStore = defineStore('messages', () => {
  const conversations = shallowRef<Record<number, Message[]>>({})
  const pagination = shallowRef<Record<number, PaginationMeta>>({})

  /** Fetch messages for a conversation. */
  async function fetchMessages(userId: number, page = 1) {
    const response = await api.get(`/messages/${userId}`, { params: { page } })
    const messages: Message[] = response.data.data
    if (page === 1) {
      conversations.value[userId] = messages
    } else {
      conversations.value[userId] = [...(conversations.value[userId] ?? []), ...messages]
    }
    pagination.value[userId] = response.data.meta
    return response.data
  }

  /** Send a message to a user. */
  async function sendMessage(userId: number, body: string) {
    const response = await api.post(`/messages/${userId}`, { body })
    const message: Message = response.data.data
    if (!conversations.value[userId]) {
      conversations.value[userId] = []
    }
    conversations.value[userId].unshift(message)
    return response.data
  }

  return { conversations, pagination, fetchMessages, sendMessage }
})
