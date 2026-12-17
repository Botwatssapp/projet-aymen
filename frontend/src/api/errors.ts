import axios from 'axios'

export interface LaravelErrorBody {
  success?: boolean
  message?: string
  code?: string
  errors?: Record<string, string[]>
}

export class ApiClientError extends Error {
  readonly status: number
  readonly code?: string
  readonly validationErrors?: Record<string, string[]>
  readonly isNetworkError: boolean

  constructor(
    message: string,
    status: number,
    options?: { code?: string; validationErrors?: Record<string, string[]>; isNetworkError?: boolean },
  ) {
    super(message)
    this.name = 'ApiClientError'
    this.status = status
    this.code = options?.code
    this.validationErrors = options?.validationErrors
    this.isNetworkError = options?.isNetworkError ?? false
  }
}

export function parseAxiosError(error: unknown): ApiClientError {
  if (axios.isAxiosError(error)) {
    if (!error.response) {
      return new ApiClientError(error.message || 'network-error', 0, { isNetworkError: true })
    }

    const status = error.response.status
    const body = error.response.data as LaravelErrorBody | undefined
    const message = body?.message ?? error.message ?? `http-${status}`

    return new ApiClientError(message, status, {
      code: body?.code,
      validationErrors: body?.errors,
    })
  }

  if (error instanceof Error) {
    return new ApiClientError(error.message, 0)
  }

  return new ApiClientError('unknown-error', 0)
}

export function toApiError(error: unknown): { status: number; message: string } {
  if (error instanceof ApiClientError) {
    return { status: error.status, message: error.message }
  }
  return parseAxiosError(error)
}