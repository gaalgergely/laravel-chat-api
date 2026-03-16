import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useNotificationStore } from '@/stores/notifications'
import { ROUTES } from './routes'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      name: 'login',
      path: ROUTES.LOGIN,
      component: () => import('@/views/LoginView.vue'),
      meta: { guest: true },
    },
    {
      name: 'register',
      path: ROUTES.REGISTER,
      component: () => import('@/views/RegisterView.vue'),
      meta: { guest: true },
    },
    {
      name: 'forgot-password',
      path: ROUTES.FORGOT_PASSWORD,
      component: () => import('@/views/ForgotPasswordView.vue'),
      meta: { guest: true },
    },
    {
      name: 'reset-password',
      path: ROUTES.RESET_PASSWORD,
      component: () => import('@/views/ResetPasswordView.vue'),
      meta: { guest: true },
    },
    {
      name: 'verify-email',
      path: ROUTES.VERIFY_EMAIL,
      component: () => import('@/views/VerifyEmailView.vue'),
      meta: { requiresAuth: true },
    },
    {
      name: 'users',
      path: ROUTES.USERS,
      component: () => import('@/views/UserListView.vue'),
      meta: { requiresAuth: true, requiresVerified: true },
    },
    {
      name: 'friends',
      path: ROUTES.FRIENDS,
      component: () => import('@/views/FriendManagementView.vue'),
      meta: { requiresAuth: true, requiresVerified: true },
    },
    {
      name: 'messages',
      path: `${ROUTES.MESSAGES}/:userId?`,
      component: () => import('@/views/MessagingView.vue'),
      meta: { requiresAuth: true, requiresVerified: true },
    },
    {
      name: 'home',
      path: ROUTES.HOME,
      redirect: ROUTES.MESSAGES,
    },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  const notifications = useNotificationStore()

  // Hydrate user data if we have a token but no user loaded yet
  if (auth.isAuthenticated && !auth.user) {
    try {
      await auth.fetchUser()
    } catch {
      // Token is invalid — clear and send to login
      auth.token = null
      auth.user = null
      localStorage.removeItem('token')
      notifications.addToast('Session expired. Please sign in again.', 'error')
      return ROUTES.LOGIN
    }
  }

  // Unauthenticated users can only visit guest routes
  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return ROUTES.LOGIN
  }

  // Authenticated users shouldn't see login/register
  if (to.meta.guest && auth.isAuthenticated) {
    return ROUTES.MESSAGES
  }

  // Authenticated but unverified users get redirected to verification notice
  if (to.meta.requiresVerified && auth.isAuthenticated && !auth.isVerified) {
    return ROUTES.VERIFY_EMAIL
  }
})

export default router
