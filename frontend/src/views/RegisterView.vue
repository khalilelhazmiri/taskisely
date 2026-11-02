<script setup lang="ts">
import { reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import AuthCard from '@/layouts/AuthCard.vue'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import { ApiError } from '@/api'

const auth = useAuthStore()
const toast = useToastStore()
const router = useRouter()

const form = reactive({ fullName: '', email: '', password: '' })
const errors = ref<Record<string, string>>({})
const error = ref('')
const loading = ref(false)

async function submit() {
  errors.value = {}
  error.value = ''
  loading.value = true
  try {
    await auth.register({ ...form })
    toast.success(`Welcome to Taskisely, ${form.fullName.split(' ')[0]}!`)
    await router.push({ name: 'projects' })
  } catch (e) {
    if (e instanceof ApiError && e.status === 422) errors.value = e.fieldErrors
    else error.value = e instanceof ApiError ? e.message : 'Unable to create the account.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <AuthCard title="Create your account" subtitle="Free, takes less than a minute.">
    <form class="space-y-4" novalidate @submit.prevent="submit">
      <div
        v-if="error"
        class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"
        role="alert"
      >
        {{ error }}
      </div>
      <div>
        <label class="label" for="fullName">Full name</label>
        <input
          id="fullName"
          v-model="form.fullName"
          autocomplete="name"
          :class="['input', errors.fullName && 'input-error']"
        />
        <p v-if="errors.fullName" class="mt-1 text-xs text-rose-600">{{ errors.fullName }}</p>
      </div>
      <div>
        <label class="label" for="email">Email</label>
        <input
          id="email"
          v-model="form.email"
          type="email"
          autocomplete="email"
          :class="['input', errors.email && 'input-error']"
        />
        <p v-if="errors.email" class="mt-1 text-xs text-rose-600">{{ errors.email }}</p>
      </div>
      <div>
        <label class="label" for="password">Password</label>
        <input
          id="password"
          v-model="form.password"
          type="password"
          autocomplete="new-password"
          :class="['input', errors.password && 'input-error']"
        />
        <p v-if="errors.password" class="mt-1 text-xs text-rose-600">{{ errors.password }}</p>
        <p v-else class="mt-1 text-xs text-slate-500">At least 8 characters.</p>
      </div>
      <button type="submit" class="btn-primary w-full py-2.5" :disabled="loading">
        {{ loading ? 'Creating account…' : 'Create account' }}
      </button>
    </form>
    <p class="mt-6 text-center text-sm text-slate-500">
      Already registered?
      <RouterLink :to="{ name: 'login' }" class="font-medium text-brand-600 hover:underline"
        >Log in</RouterLink
      >
    </p>
  </AuthCard>
</template>
