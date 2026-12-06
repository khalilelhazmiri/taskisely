import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { authApi, type User } from '@/api'

const TOKEN_KEY = 'taskisely.token'

/** Reads the `exp` claim (seconds) of a JWT without verifying it: verification is the API's job. */
export function tokenExpiry(token: string): number | null {
  try {
    const payload = token.split('.')[1]
    if (!payload) return null
    const json = JSON.parse(atob(payload.replace(/-/g, '+').replace(/_/g, '/')))
    return typeof json.exp === 'number' ? json.exp : null
  } catch {
    return null
  }
}

export function isTokenExpired(token: string, now = Date.now()): boolean {
  const exp = tokenExpiry(token)
  return exp === null || exp * 1000 <= now
}

export const useAuthStore = defineStore('auth', () => {
  const stored = localStorage.getItem(TOKEN_KEY)
  const token = ref<string | null>(stored && !isTokenExpired(stored) ? stored : null)
  const user = ref<User | null>(null)

  const isAuthenticated = computed(() => token.value !== null)

  function setToken(value: string | null) {
    token.value = value
    if (value) localStorage.setItem(TOKEN_KEY, value)
    else localStorage.removeItem(TOKEN_KEY)
  }

  async function login(email: string, password: string) {
    const { token: jwt } = await authApi.login(email, password)
    setToken(jwt)
    await fetchUser()
  }

  async function register(payload: { email: string; password: string; fullName: string }) {
    const result = await authApi.register(payload)
    setToken(result.token)
    user.value = result.user
  }

  async function fetchUser() {
    if (!token.value) return null
    user.value = await authApi.me()
    return user.value
  }

  async function updateProfile(payload: Parameters<typeof authApi.updateProfile>[0]) {
    user.value = await authApi.updateProfile(payload)
  }

  function logout() {
    setToken(null)
    user.value = null
  }

  return { token, user, isAuthenticated, login, register, fetchUser, updateProfile, logout }
})
