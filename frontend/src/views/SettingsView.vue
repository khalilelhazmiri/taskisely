<script setup lang="ts">
import { reactive, ref } from 'vue'
import { Moon, Sun } from 'lucide-vue-next'
import { ApiError } from '@/api'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import { useTheme } from '@/composables/useTheme'
import PageHeader from '@/components/ui/PageHeader.vue'
import { formatDate } from '@/utils/date'

const auth = useAuthStore()
const toast = useToastStore()
const { theme, toggle } = useTheme()

const profile = reactive({ fullName: auth.user?.fullName ?? '' })
const profileErrors = ref<Record<string, string>>({})
const savingProfile = ref(false)

const password = reactive({ currentPassword: '', newPassword: '', confirm: '' })
const passwordErrors = ref<Record<string, string>>({})
const savingPassword = ref(false)

async function saveProfile() {
  profileErrors.value = {}
  savingProfile.value = true
  try {
    await auth.updateProfile({ fullName: profile.fullName })
    toast.success('Profile updated')
  } catch (e) {
    if (e instanceof ApiError && e.status === 422) profileErrors.value = e.fieldErrors
    else toast.error(e)
  } finally {
    savingProfile.value = false
  }
}

async function savePassword() {
  passwordErrors.value = {}
  if (password.newPassword !== password.confirm) {
    passwordErrors.value = { confirm: 'Passwords do not match.' }
    return
  }
  savingPassword.value = true
  try {
    await auth.updateProfile({
      currentPassword: password.currentPassword,
      newPassword: password.newPassword,
    })
    Object.assign(password, { currentPassword: '', newPassword: '', confirm: '' })
    toast.success('Password changed')
  } catch (e) {
    if (e instanceof ApiError && e.status === 422) passwordErrors.value = e.fieldErrors
    else toast.error(e)
  } finally {
    savingPassword.value = false
  }
}
</script>

<template>
  <div class="mx-auto max-w-3xl p-4 sm:p-6 lg:p-8">
    <PageHeader
      title="Settings"
      :subtitle="
        auth.user?.createdAt ? `Member since ${formatDate(auth.user.createdAt)}` : undefined
      "
    />

    <div class="space-y-6">
      <section class="card">
        <form novalidate @submit.prevent="saveProfile">
          <div class="space-y-4 p-5">
            <div>
              <h2 class="font-semibold">Profile</h2>
              <p class="text-sm text-slate-500">How you appear in Taskisely.</p>
            </div>
            <div>
              <label class="label" for="email">Email</label>
              <input
                id="email"
                :value="auth.user?.email"
                class="input bg-slate-50 text-slate-500 dark:bg-slate-800"
                disabled
              />
            </div>
            <div>
              <label class="label" for="fullName">Full name</label>
              <input
                id="fullName"
                v-model="profile.fullName"
                :class="['input', profileErrors.fullName && 'input-error']"
                maxlength="100"
              />
              <p v-if="profileErrors.fullName" class="mt-1 text-xs text-rose-600">
                {{ profileErrors.fullName }}
              </p>
            </div>
          </div>
          <footer
            class="flex justify-end border-t border-slate-200 px-5 py-3 dark:border-slate-800"
          >
            <button type="submit" class="btn-primary" :disabled="savingProfile">
              {{ savingProfile ? 'Saving…' : 'Save profile' }}
            </button>
          </footer>
        </form>
      </section>

      <section class="card">
        <form novalidate @submit.prevent="savePassword">
          <div class="space-y-4 p-5">
            <div>
              <h2 class="font-semibold">Password</h2>
              <p class="text-sm text-slate-500">Use at least 8 characters.</p>
            </div>
            <div>
              <label class="label" for="currentPassword">Current password</label>
              <input
                id="currentPassword"
                v-model="password.currentPassword"
                type="password"
                autocomplete="current-password"
                :class="['input', passwordErrors.currentPassword && 'input-error']"
              />
              <p v-if="passwordErrors.currentPassword" class="mt-1 text-xs text-rose-600">
                {{ passwordErrors.currentPassword }}
              </p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label class="label" for="newPassword">New password</label>
                <input
                  id="newPassword"
                  v-model="password.newPassword"
                  type="password"
                  autocomplete="new-password"
                  :class="['input', passwordErrors.newPassword && 'input-error']"
                />
                <p v-if="passwordErrors.newPassword" class="mt-1 text-xs text-rose-600">
                  {{ passwordErrors.newPassword }}
                </p>
              </div>
              <div>
                <label class="label" for="confirm">Confirm new password</label>
                <input
                  id="confirm"
                  v-model="password.confirm"
                  type="password"
                  autocomplete="new-password"
                  :class="['input', passwordErrors.confirm && 'input-error']"
                />
                <p v-if="passwordErrors.confirm" class="mt-1 text-xs text-rose-600">
                  {{ passwordErrors.confirm }}
                </p>
              </div>
            </div>
          </div>
          <footer
            class="flex justify-end border-t border-slate-200 px-5 py-3 dark:border-slate-800"
          >
            <button
              type="submit"
              class="btn-primary"
              :disabled="savingPassword || !password.currentPassword || !password.newPassword"
            >
              {{ savingPassword ? 'Saving…' : 'Change password' }}
            </button>
          </footer>
        </form>
      </section>

      <section class="card flex items-center justify-between gap-4 p-5">
        <div>
          <h2 class="font-semibold">Appearance</h2>
          <p class="text-sm text-slate-500">Currently using the {{ theme }} theme.</p>
        </div>
        <button type="button" class="btn-secondary" @click="toggle">
          <component :is="theme === 'dark' ? Sun : Moon" class="size-4" />
          Switch to {{ theme === 'dark' ? 'light' : 'dark' }}
        </button>
      </section>
    </div>
  </div>
</template>
