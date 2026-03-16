/** Basic email format validation */
const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

/** Max lengths for URL params to prevent abuse */
const MAX_TOKEN_LENGTH = 500
const MAX_EMAIL_LENGTH = 255

/**
 * Validates password reset URL params.
 * Returns true if token and email are valid for API submission.
 */
export function isValidResetParams(token: string, email: string): boolean {
  if (!token || typeof token !== 'string') return false
  if (!email || typeof email !== 'string') return false
  if (token.length > MAX_TOKEN_LENGTH) return false
  if (email.length > MAX_EMAIL_LENGTH) return false
  return EMAIL_REGEX.test(email.trim())
}
