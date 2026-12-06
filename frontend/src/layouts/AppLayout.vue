<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router'
import {
  CheckSquare,
  FolderKanban,
  LayoutDashboard,
  LogOut,
  Menu,
  Moon,
  Plus,
  Settings,
  Sun,
  X,
} from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useProjectsStore } from '@/stores/projects'
import { useToastStore } from '@/stores/toast'
import { useTheme } from '@/composables/useTheme'
import ProjectModal from '@/components/ProjectModal.vue'

const auth = useAuthStore()
const projects = useProjectsStore()
const toast = useToastStore()
const router = useRouter()
const route = useRoute()
const { theme, toggle } = useTheme()

const sidebarOpen = ref(false)
const projectModalOpen = ref(false)

const nav = [
  { to: { name: 'dashboard' }, label: 'Dashboard', icon: LayoutDashboard },
  { to: { name: 'tasks' }, label: 'My tasks', icon: CheckSquare },
  { to: { name: 'projects' }, label: 'Projects', icon: FolderKanban },
  { to: { name: 'settings' }, label: 'Settings', icon: Settings },
]

onMounted(() => projects.ensureLoaded().catch((e) => toast.error(e)))

// close the mobile drawer on navigation
watch(
  () => route.fullPath,
  () => (sidebarOpen.value = false),
)

function logout() {
  auth.logout()
  projects.reset()
  router.push({ name: 'login' })
}
</script>

<template>
  <div class="min-h-screen lg:flex">
    <!-- mobile top bar -->
    <div
      class="sticky top-0 z-20 flex items-center gap-3 border-b border-slate-200 bg-white/80 px-4 py-3 backdrop-blur lg:hidden dark:border-slate-800 dark:bg-slate-900/80"
    >
      <button
        type="button"
        class="btn-ghost p-1.5"
        aria-label="Open menu"
        @click="sidebarOpen = true"
      >
        <Menu class="size-5" />
      </button>
      <span class="font-semibold">Taskisely</span>
    </div>

    <div
      v-if="sidebarOpen"
      class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"
      @click="sidebarOpen = false"
    />

    <aside
      :class="[
        'fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0 dark:border-slate-800 dark:bg-slate-900',
        sidebarOpen ? 'translate-x-0' : '-translate-x-full',
      ]"
    >
      <div class="flex items-center gap-2.5 px-5 py-5">
        <img src="/favicon.svg" alt="" class="size-8" />
        <span class="text-lg font-semibold tracking-tight">Taskisely</span>
        <button
          type="button"
          class="btn-ghost ml-auto p-1.5 lg:hidden"
          aria-label="Close menu"
          @click="sidebarOpen = false"
        >
          <X class="size-5" />
        </button>
      </div>

      <nav class="space-y-0.5 px-3" aria-label="Main">
        <RouterLink
          v-for="item in nav"
          :key="item.label"
          :to="item.to"
          class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white"
          exact-active-class="!bg-brand-50 !text-brand-700 dark:!bg-brand-500/10 dark:!text-brand-100"
        >
          <component :is="item.icon" class="size-4.5" />
          {{ item.label }}
        </RouterLink>
      </nav>

      <div class="mt-6 flex items-center justify-between px-6">
        <h2 class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Projects</h2>
        <button
          type="button"
          class="rounded p-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800"
          aria-label="New project"
          @click="projectModalOpen = true"
        >
          <Plus class="size-4" />
        </button>
      </div>
      <nav class="mt-2 flex-1 space-y-0.5 overflow-y-auto px-3" aria-label="Projects">
        <RouterLink
          v-for="p in projects.active"
          :key="p.id"
          :to="{ name: 'project-board', params: { id: p.id } }"
          class="flex items-center gap-3 rounded-lg px-3 py-1.5 text-sm text-slate-600 transition hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800"
          active-class="!bg-slate-100 !text-slate-900 font-medium dark:!bg-slate-800 dark:!text-white"
        >
          <span class="size-2.5 shrink-0 rounded-full" :style="{ backgroundColor: p.color }" />
          <span class="truncate">{{ p.name }}</span>
          <span class="ml-auto text-xs text-slate-400 tabular-nums">{{
            p.stats.total - p.stats.done
          }}</span>
        </RouterLink>
        <p
          v-if="projects.loaded && !projects.active.length"
          class="px-3 py-1.5 text-sm text-slate-400"
        >
          No projects yet
        </p>
      </nav>

      <div class="border-t border-slate-200 p-3 dark:border-slate-800">
        <div class="flex items-center gap-3 rounded-lg px-2 py-2">
          <div
            class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-semibold text-white"
          >
            {{ auth.user?.initials }}
          </div>
          <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium">
              {{ auth.user?.fullName || auth.user?.email }}
            </p>
            <p class="truncate text-xs text-slate-500">{{ auth.user?.email }}</p>
          </div>
        </div>
        <div class="mt-1 flex gap-1">
          <button
            type="button"
            class="btn-ghost flex-1 justify-start px-2 py-1.5 text-xs"
            @click="toggle"
          >
            <component :is="theme === 'dark' ? Sun : Moon" class="size-4" />
            {{ theme === 'dark' ? 'Light' : 'Dark' }} mode
          </button>
          <button type="button" class="btn-ghost px-2 py-1.5 text-xs" @click="logout">
            <LogOut class="size-4" /> Log out
          </button>
        </div>
      </div>
    </aside>

    <main class="min-w-0 flex-1">
      <RouterView />
    </main>

    <ProjectModal
      :open="projectModalOpen"
      :project="null"
      @close="projectModalOpen = false"
      @saved="(p) => router.push({ name: 'project-board', params: { id: p.id } })"
    />
  </div>
</template>
