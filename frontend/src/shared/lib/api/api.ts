
import { ApiError } from './ApiError'
import type { ApiFailure, ApiSuccess } from './types'

type RequestOptions = {
  method?: 'GET' | 'POST'
  body?: unknown
}

export async function request<T = object>(
  path: string,
  options: RequestOptions = {},
): Promise<ApiSuccess<T>> {
  const method = options.method ?? 'GET'

  const headers: Record<string, string> = {
    'Content-Type': 'application/json',
  }

  if (method === 'POST') {
    const csrf = await request<{ csrf_token: string }>(
      '/api/frontend/csrf',
    )

    headers['X-CSRF-Token'] = csrf.csrf_token
  }

  const response = await fetch(path, {
    method,
    headers,
    credentials: 'include',
    body:
      options.body === undefined
        ? undefined
        : JSON.stringify(options.body),
  })

  let data: ApiSuccess<T> | ApiFailure

  try {
    data = await response.json()
  } catch {
    throw new ApiError({
      is_successful: false,
      time: new Date().toISOString(),
      error: 'Сервер вернул некорректный ответ',
    })
  }

  if (!data.is_successful) {
    throw new ApiError(data as ApiFailure)
  }

  return data as ApiSuccess<T>
}
