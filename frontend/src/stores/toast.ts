import { ref } from 'vue'
import { defineStore } from 'pinia'
import { ApiError } from '@/api'

export interface Toast {
  id: number
  type: 'success' | 'error' | 'info'
  message: string
}

export const useToastStore = defineStore('toast', () => {
  const toasts = ref<Toast[]>([])
  let nextId = 1

  function push(type: Toast['type'], message: string, timeout = 4000) {
    const id = nextId++
    toasts.value.push({ id, type, message })
    if (timeout > 0) setTimeout(() => dismiss(id), timeout)
  }

  function dismiss(id: number) {
    toasts.value = toasts.value.filter((t) => t.id !== id)
  }

  return {
    toasts,
    dismiss,
    success: (message: string) => push('success', message),
    info: (message: string) => push('info', message),
    error: (error: unknown, fallback = 'Something went wrong.') =>
      push('error', error instanceof ApiError ? error.message : fallback, 6000),
  }
})
