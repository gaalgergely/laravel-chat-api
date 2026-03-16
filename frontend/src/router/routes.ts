/** Route path constants for type-safe navigation */
export const ROUTES = {
  LOGIN: '/login',
  REGISTER: '/register',
  FORGOT_PASSWORD: '/forgot-password',
  RESET_PASSWORD: '/reset-password',
  VERIFY_EMAIL: '/verify-email',
  USERS: '/users',
  FRIENDS: '/friends',
  MESSAGES: '/messages',
  HOME: '/',
} as const

/** Route names for programmatic navigation */
export const ROUTE_NAMES = {
  LOGIN: 'login',
  REGISTER: 'register',
  FORGOT_PASSWORD: 'forgot-password',
  RESET_PASSWORD: 'reset-password',
  VERIFY_EMAIL: 'verify-email',
  USERS: 'users',
  FRIENDS: 'friends',
  MESSAGES: 'messages',
  HOME: 'home',
} as const
