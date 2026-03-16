import { ref, computed } from 'vue'
import { defineStore } from 'pinia'
import api from '@/lib/axios'
import router from '@/router'
import { unwrapData } from '@/lib/api'
import { ROUTES } from '@/router/routes'
import type { User } from '@/types'

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(localStorage.getItem('token'))
  const user = ref<User | null>(null)

  const isAuthenticated = computed(() => !!token.value)
  const isVerified = computed(() => !!user.value?.email_verified_at)
  const userName = computed(() => user.value?.name ?? '')

  /**
   * Register a new user.
   * @param data - Registration form data
   * @returns API response
   */
  async function register(data: { name: string; email: string; password: string; password_confirmation: string }) {
    const response = await api.post('/register', data)
    return response.data
  }

  /**
   * Log in with email and password.
   * @param data - Login credentials
   * @returns API response with token and user
   */
  async function login(data: { email: string; password: string }) {
    const response = await api.post('/login', data)
    const dataPayload = unwrapData<{ token: string; user: User }>(response)
    token.value = dataPayload.token
    user.value = dataPayload.user
    localStorage.setItem('token', dataPayload.token)
    return response.data
  }

  /**
   * Log out and clear session.
   * Clears state and redirects even if API call fails.
   */
  async function logout() {
    try {
      await api.post('/logout')
    } finally {
      token.value = null
      user.value = null
      localStorage.removeItem('token')
      router.push(ROUTES.LOGIN)
    }
  }

  /**
   * Fetch the current authenticated user.
   * @returns User data
   */
  async function fetchUser() {
    const response = await api.get('/user')
    user.value = unwrapData<User>(response)
    return user.value
  }

  /**
   * Resend the email verification link.
   * @returns API response
   */
  async function resendVerification() {
    const response = await api.post('/email/resend')
    return response.data
  }

  return { token, user, isAuthenticated, isVerified, userName, register, login, logout, fetchUser, resendVerification }
})
