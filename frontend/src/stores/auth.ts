import { ref, computed } from 'vue'
import { defineStore } from 'pinia'
import api from '@/lib/axios'
import router from '@/router'
import type { User } from '@/types'

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(localStorage.getItem('token'))
  const user = ref<User | null>(null)

  const isAuthenticated = computed(() => !!token.value)
  const isVerified = computed(() => !!user.value?.email_verified_at)
  const userName = computed(() => user.value?.name ?? '')

  async function register(data: { name: string; email: string; password: string; password_confirmation: string }) {
    const response = await api.post('/register', data)
    return response.data
  }

  async function login(data: { email: string; password: string }) {
    const response = await api.post('/login', data)
    const dataPayload = response.data.data ?? response.data
    token.value = dataPayload.token
    user.value = dataPayload.user
    localStorage.setItem('token', dataPayload.token)
    return response.data
  }

  async function logout() {
    try {
      await api.post('/logout')
    } finally {
      token.value = null
      user.value = null
      localStorage.removeItem('token')
      router.push('/login')
    }
  }

  async function fetchUser() {
    const response = await api.get('/user')
    user.value = response.data.data ?? response.data
    return user.value
  }

  async function resendVerification() {
    const response = await api.post('/email/resend')
    return response.data
  }

  return { token, user, isAuthenticated, isVerified, userName, register, login, logout, fetchUser, resendVerification }
})
