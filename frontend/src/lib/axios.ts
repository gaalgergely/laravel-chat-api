import axios from 'axios'
import router from '@/router'
import { useNotificationStore } from '@/stores/notifications'
import { ROUTES } from '@/router/routes'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api/v1',
  headers: {
    Accept: 'application/json',
  },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    const notifications = useNotificationStore()

    if (!error.response) {
      notifications.addToast('Check your internet connection. Please try again.', 'error')
      return Promise.reject(error)
    }

    if (error.response.status === 401) {
      localStorage.removeItem('token')
      router.push(ROUTES.LOGIN)
    } else if (error.response.status >= 500) {
      notifications.addToast('Something went wrong. Please try again.', 'error')
    }

    return Promise.reject(error)
  },
)

export default api
