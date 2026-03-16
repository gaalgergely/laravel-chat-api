import { ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/lib/axios'
import type { User, PaginationMeta } from '@/types'

export const useUserStore = defineStore('users', () => {
  const users = ref<User[]>([])
  const pagination = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 15, total: 0 })
  const nameFilter = ref('')

  async function fetchUsers(page = 1, perPage = 15, name?: string) {
    const params: Record<string, string | number> = { page, per_page: perPage }
    if (name) params.name = name
    const response = await api.get('/users', { params })
    users.value = response.data.data
    pagination.value = response.data.meta
    return response.data
  }

  return { users, pagination, nameFilter, fetchUsers }
})
