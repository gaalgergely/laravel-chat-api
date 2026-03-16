import { ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/lib/axios'
import type { User, FriendRequest, PaginationMeta } from '@/types'

export const useFriendStore = defineStore('friends', () => {
  const friends = ref<User[]>([])
  const friendRequests = ref<FriendRequest[]>([])
  const pagination = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 15, total: 0 })

  async function fetchFriends(page = 1) {
    const response = await api.get('/friends', { params: { page } })
    friends.value = response.data.data.map((f: { friend: User }) => f.friend)
    pagination.value = response.data.meta
    return response.data
  }

  async function fetchFriendRequests() {
    const response = await api.get('/friend-requests')
    friendRequests.value = response.data.data
    return response.data
  }

  async function sendFriendRequest(userId: number) {
    const response = await api.post('/friend-requests', { recipient_id: userId })
    return response.data
  }

  async function acceptRequest(id: number) {
    const response = await api.put(`/friend-requests/${id}/accept`)
    friendRequests.value = friendRequests.value.filter((r) => r.id !== id)
    return response.data
  }

  async function declineRequest(id: number) {
    const response = await api.put(`/friend-requests/${id}/decline`)
    friendRequests.value = friendRequests.value.filter((r) => r.id !== id)
    return response.data
  }

  async function removeFriend(userId: number) {
    const response = await api.delete(`/friends/${userId}`)
    friends.value = friends.value.filter((f) => f.id !== userId)
    return response.data
  }

  return { friends, friendRequests, pagination, fetchFriends, fetchFriendRequests, sendFriendRequest, acceptRequest, declineRequest, removeFriend }
})
