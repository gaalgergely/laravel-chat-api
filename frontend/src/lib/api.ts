/**
 * Unwraps API response data.
 * Laravel API Resources may return { data: T } or T directly.
 */
export function unwrapData<T>(response: { data: T | { data: T } }): T {
  const data = response.data
  if (data && typeof data === 'object' && 'data' in data) {
    return (data as { data: T }).data
  }
  return data as T
}
