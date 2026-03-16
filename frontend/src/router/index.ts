import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/login',
      component: () => import('@/views/LoginView.vue'),
      meta: { guest: true },
    },
    {
      path: '/register',
      component: () => import('@/views/RegisterView.vue'),
      meta: { guest: true },
    },
    {
      path: '/forgot-password',
      component: () => import('@/views/ForgotPasswordView.vue'),
      meta: { guest: true },
    },
    {
      path: '/reset-password',
      component: () => import('@/views/ResetPasswordView.vue'),
      meta: { guest: true },
    },
    {
      path: '/verify-email',
      component: () => import('@/views/VerifyEmailView.vue'),
      meta: { requiresAuth: true },
    },
    {
      path: '/users',
      component: () => import('@/views/UserListView.vue'),
      meta: { requiresAuth: true, requiresVerified: true },
    },
    {
      path: '/friends',
      component: () => import('@/views/FriendManagementView.vue'),
      meta: { requiresAuth: true, requiresVerified: true },
    },
    {
      path: '/messages/:userId?',
      component: () => import('@/views/MessagingView.vue'),
      meta: { requiresAuth: true, requiresVerified: true },
    },
    {
      path: '/',
      redirect: '/messages',
    },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  // Hydrate user data if we have a token but no user loaded yet
  if (auth.isAuthenticated && !auth.user) {
    try {
      await auth.fetchUser()
    } catch {
      // Token is invalid — clear and send to login
      auth.token = null
      auth.user = null
      localStorage.removeItem('token')
      return '/login'
    }
  }

  // Unauthenticated users can only visit guest routes
  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return '/login'
  }

  // Authenticated users shouldn't see login/register
  if (to.meta.guest && auth.isAuthenticated) {
    return '/messages'
  }

  // Authenticated but unverified users get redirected to verification notice
  if (to.meta.requiresVerified && auth.isAuthenticated && !auth.isVerified) {
    return '/verify-email'
  }
})

export default router
