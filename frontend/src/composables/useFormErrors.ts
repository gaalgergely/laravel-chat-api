import axios from 'axios'

export type FormErrors = Record<string, string[]>

/**
 * Extracts validation errors from an Axios 422 response.
 * Returns the errors object if present, otherwise undefined.
 */
export function extractFormErrors(e: unknown): FormErrors | undefined {
  if (!axios.isAxiosError(e)) return undefined
  if (e.response?.status !== 422 || !e.response.data?.errors) return undefined
  return e.response.data.errors as FormErrors
}

/**
 * Extracts a single message from an Axios error response.
 * Falls back to defaultMessage if no message is found.
 */
export function extractErrorMessage(e: unknown, defaultMessage: string): string {
  if (!axios.isAxiosError(e)) return defaultMessage
  const msg = e.response?.data?.message
  return typeof msg === 'string' ? msg : defaultMessage
}
