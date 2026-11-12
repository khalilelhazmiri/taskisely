import { beforeEach, describe, expect, it } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { isTokenExpired, tokenExpiry, useAuthStore } from '@/stores/auth'

function jwt(payload: object) {
  const encode = (o: object) =>
    btoa(JSON.stringify(o)).replace(/=+$/, '').replace(/\+/g, '-').replace(/\//g, '_')
  return `${encode({ alg: 'RS256' })}.${encode(payload)}.signature`
}

describe('token helpers', () => {
  it('reads the exp claim', () => {
    expect(tokenExpiry(jwt({ exp: 1700000000 }))).toBe(1700000000)
    expect(tokenExpiry('not-a-jwt')).toBeNull()
  })

  it('detects expired tokens', () => {
    const now = 1700000000 * 1000
    expect(isTokenExpired(jwt({ exp: 1700000100 }), now)).toBe(false)
    expect(isTokenExpired(jwt({ exp: 1699999999 }), now)).toBe(true)
    expect(isTokenExpired(jwt({}), now)).toBe(true)
  })
})

describe('auth store', () => {
  beforeEach(() => {
    localStorage.clear()
    setActivePinia(createPinia())
  })

  it('restores a valid token from storage', () => {
    const token = jwt({ exp: Math.floor(Date.now() / 1000) + 3600 })
    localStorage.setItem('taskisely.token', token)

    const auth = useAuthStore()

    expect(auth.isAuthenticated).toBe(true)
    expect(auth.token).toBe(token)
  })

  it('ignores an expired token', () => {
    localStorage.setItem('taskisely.token', jwt({ exp: 1 }))
    expect(useAuthStore().isAuthenticated).toBe(false)
  })

  it('clears everything on logout', () => {
    localStorage.setItem('taskisely.token', jwt({ exp: Math.floor(Date.now() / 1000) + 3600 }))
    const auth = useAuthStore()

    auth.logout()

    expect(auth.isAuthenticated).toBe(false)
    expect(localStorage.getItem('taskisely.token')).toBeNull()
  })
})
