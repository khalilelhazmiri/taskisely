<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AuthCard from '@/layouts/AuthCard.vue'
import { useAuthStore } from '@/stores/auth'
import { ApiError } from '@/api'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const email = ref('')
const password = ref('')
const error = ref('')
const loading = ref(false)

async function submit() {
  error.value = ''
  loading.value = true
  try {
    await auth.login(email.value, password.value)
    const redirect =
      typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/')
        ? route.query.redirect
        : '/'
    await router.push(redirect)
  } catch (e) {
    error.value = e instanceof ApiError ? e.message : 'Unable to log in.'
  } finally {
    loading.value = false
  }
}

function useDemo() {
  email.value = 'demo@taskisely.dev'
  password.value = 'demo1234'
  submit()
}
</script>

<template>
  <AuthCard title="Welcome back" subtitle="Log in to pick up where you left off.">
    <form class="space-y-4" @submit.prevent="submit">
      <div
        v-if="error"
        class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"
        role="alert"
      >
        {{ error }}
      </div>
      <div>
        <label class="label" for="email">Email</label>
        <input
          id="email"
          v-model="email"
          type="email"
          autocomplete="email"
          class="input"
          required
        />
      </div>
      <div>
        <label class="label" for="password">Password</label>
        <input
          id="password"
          v-model="password"
          type="password"
          autocomplete="current-password"
          class="input"
          required
        />
      </div>
      <button type="submit" class="btn-primary w-full py-2.5" :disabled="loading">
        {{ loading ? 'Logging in…' : 'Log in' }}
      </button>
      <button
        type="button"
        class="btn-secondary w-full py-2.5"
        :disabled="loading"
        @click="useDemo"
      >
        Try the demo account
      </button>
    </form>
    <p class="mt-6 text-center text-sm text-slate-500">
      No account yet?
      <RouterLink :to="{ name: 'register' }" class="font-medium text-brand-600 hover:underline"
        >Create one</RouterLink
      >
    </p>
  </AuthCard>
</template>
