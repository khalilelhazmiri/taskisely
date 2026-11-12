import { afterEach, describe, expect, it, vi } from 'vitest'
import { ApiError, buildQuery, configureClient, request } from '@/api/client'

afterEach(() => {
  vi.unstubAllGlobals()
  configureClient({ getToken: () => null, onUnauthorized: () => {} })
})

function mockFetch(status: number, body: unknown) {
  const fetchMock = vi.fn<typeof fetch>().mockResolvedValue(
    new Response(body === null ? null : JSON.stringify(body), {
      status,
      headers: { 'Content-Type': 'application/json' },
    }),
  )
  vi.stubGlobal('fetch', fetchMock)
  return fetchMock
}

describe('buildQuery', () => {
  it('skips empty values and joins arrays', () => {
    expect(
      buildQuery({
        q: 'bug',
        status: ['todo', 'done'],
        page: 2,
        priority: undefined,
        tag: '',
        empty: [],
      }),
    ).toBe('?q=bug&status=todo%2Cdone&page=2')
    expect(buildQuery({})).toBe('')
  })
})

describe('request', () => {
  it('sends the bearer token and JSON body', async () => {
    configureClient({ getToken: () => 'abc', onUnauthorized: () => {} })
    const fetchMock = mockFetch(201, { id: 1 })

    const data = await request<{ id: number }>('POST', '/api/projects', { body: { name: 'P' } })

    expect(data).toEqual({ id: 1 })
    const [url, init] = fetchMock.mock.calls[0]!
    const headers = init?.headers as Record<string, string>
    expect(url).toBe('/api/projects')
    expect(headers.Authorization).toBe('Bearer abc')
    expect(headers['Content-Type']).toBe('application/json')
    expect(init?.body).toBe('{"name":"P"}')
  })

  it('returns undefined for 204 responses', async () => {
    mockFetch(204, null)
    await expect(request('DELETE', '/api/tasks/1')).resolves.toBeUndefined()
  })

  it('throws ApiError with field errors on 422', async () => {
    mockFetch(422, {
      status: 422,
      message: 'Validation failed.',
      violations: [
        { field: 'title', message: 'This value should not be blank.' },
        { field: 'title', message: 'Second message' },
      ],
    })

    const error: unknown = await request('POST', '/api/tasks', { body: {} }).catch(
      (e: unknown) => e,
    )

    expect(error).toBeInstanceOf(ApiError)
    expect((error as ApiError).status).toBe(422)
    expect((error as ApiError).fieldErrors).toEqual({ title: 'This value should not be blank.' })
  })

  it('calls the unauthorized handler when an authenticated call gets a 401', async () => {
    const onUnauthorized = vi.fn<() => void>()
    configureClient({ getToken: () => 'expired', onUnauthorized })
    mockFetch(401, { status: 401, message: 'Session expired' })

    await expect(request('GET', '/api/me')).rejects.toThrow('Session expired')
    expect(onUnauthorized).toHaveBeenCalledOnce()
  })

  it('does not log out on a failed login (no token yet)', async () => {
    const onUnauthorized = vi.fn<() => void>()
    configureClient({ getToken: () => null, onUnauthorized })
    mockFetch(401, { status: 401, message: 'Invalid email or password.' })

    await expect(request('POST', '/api/auth/login', { body: {} })).rejects.toThrow(
      'Invalid email or password.',
    )
    expect(onUnauthorized).not.toHaveBeenCalled()
  })

  it('reports network failures as status 0', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn<typeof fetch>().mockRejectedValue(new TypeError('Failed to fetch')),
    )
    await expect(request('GET', '/api/me')).rejects.toMatchObject({ status: 0 })
  })
})
