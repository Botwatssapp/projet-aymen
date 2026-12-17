import { ApiClientError } from './errors'

export interface ApiEnvelope<T> {
  success: boolean
  data: T
  message?: string | null
  meta?: Record<string, unknown>
}

export function assertApiSuccess<T>(body: ApiEnvelope<T> | { success?: boolean }): asserts body is ApiEnvelope<T> {
  if (!body || body.success !== true) {
    const message =
      body && typeof body === 'object' && 'message' in body && typeof body.message === 'string'
        ? body.message
        : 'api-error'
    throw new ApiClientError(message, 500)
  }
}

export function unwrapApiData<T>(body: ApiEnvelope<T>): T {
  assertApiSuccess(body)
  return body.data
}