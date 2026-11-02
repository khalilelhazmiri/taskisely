<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import {
  AlarmClock,
  CalendarCheck,
  CircleCheckBig,
  ListTodo,
  Plus,
  Sparkles,
} from 'lucide-vue-next'
import { dashboardApi, type Dashboard, type Task } from '@/api'
import { useAuthStore } from '@/stores/auth'
import { useProjectsStore } from '@/stores/projects'
import { useToastStore } from '@/stores/toast'
import PageHeader from '@/components/ui/PageHeader.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import PriorityBadge from '@/components/ui/PriorityBadge.vue'
import DueDate from '@/components/ui/DueDate.vue'
import ActivityChart from '@/components/charts/ActivityChart.vue'
import StatusDonut from '@/components/charts/StatusDonut.vue'
import TaskModal from '@/components/TaskModal.vue'

const auth = useAuthStore()
const projects = useProjectsStore()
const toast = useToastStore()

const data = ref<Dashboard | null>(null)
const loading = ref(true)
const editing = ref<Task | null>(null)
const modalOpen = ref(false)

const greeting = computed(() => {
  const hour = new Date().getHours()
  const part = hour < 12 ? 'morning' : hour < 18 ? 'afternoon' : 'evening'
  const name = auth.user?.fullName.split(' ')[0]
  return `Good ${part}${name ? `, ${name}` : ''}`
})

const cards = computed(() => {
  const t = data.value?.totals
  if (!t) return []
  return [
    {
      label: 'Open tasks',
      value: t.open,
      icon: ListTodo,
      tone: 'text-brand-600 bg-brand-50 dark:bg-brand-500/10',
    },
    {
      label: 'Due today',
      value: t.dueToday,
      icon: CalendarCheck,
      tone: 'text-amber-600 bg-amber-50 dark:bg-amber-500/10',
    },
    {
      label: 'Overdue',
      value: t.overdue,
      icon: AlarmClock,
      tone: 'text-rose-600 bg-rose-50 dark:bg-rose-500/10',
    },
    {
      label: 'Completion rate',
      value: `${t.completionRate}%`,
      icon: CircleCheckBig,
      tone: 'text-emerald-600 bg-emerald-50 dark:bg-emerald-500/10',
    },
  ]
})

async function load() {
  try {
    data.value = await dashboardApi.get()
  } catch (e) {
    toast.error(e)
  } finally {
    loading.value = false
  }
}

function openTask(task: Task | null) {
  editing.value = task
  modalOpen.value = true
}

async function onChanged(task: Task) {
  await Promise.all([load(), projects.refresh(task.project.id)])
}

onMounted(load)
</script>

<template>
  <div class="mx-auto max-w-7xl p-4 sm:p-6 lg:p-8">
    <PageHeader :title="greeting" subtitle="Here is what is happening across your projects.">
      <button
        type="button"
        class="btn-primary"
        :disabled="!projects.active.length"
        @click="openTask(null)"
      >
        <Plus class="size-4" /> New task
      </button>
    </PageHeader>

    <div v-if="loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <div v-for="n in 4" :key="n" class="card h-24 animate-pulse" />
    </div>

    <template v-else-if="data && data.totals.projects === 0">
      <div class="card">
        <EmptyState
          :icon="Sparkles"
          title="Start with a project"
          description="Projects group your tasks. Create one, then add tasks to its board."
        >
          <RouterLink :to="{ name: 'projects' }" class="btn-primary">Create a project</RouterLink>
        </EmptyState>
      </div>
    </template>

    <template v-else-if="data">
      <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Key figures">
        <div v-for="c in cards" :key="c.label" class="card flex items-center gap-4 p-5">
          <div :class="['rounded-lg p-2.5', c.tone]">
            <component :is="c.icon" class="size-5" />
          </div>
          <div>
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ c.label }}</p>
            <p class="text-2xl font-semibold tabular-nums">{{ c.value }}</p>
          </div>
        </div>
      </section>

      <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card p-5 lg:col-span-2">
          <h2 class="mb-1 font-semibold">Activity</h2>
          <ActivityChart :data="data.activity" />
        </section>

        <section class="card p-5">
          <h2 class="mb-4 font-semibold">Tasks by status</h2>
          <StatusDonut :counts="data.byStatus" />
        </section>

        <section class="card lg:col-span-2">
          <header class="flex items-center justify-between px-5 pt-5 pb-3">
            <h2 class="font-semibold">Upcoming deadlines</h2>
            <RouterLink
              :to="{ name: 'tasks', query: { sort: 'dueDate' } }"
              class="text-sm text-brand-600 hover:underline"
              >View all</RouterLink
            >
          </header>
          <ul v-if="data.upcoming.length" class="divide-y divide-slate-100 dark:divide-slate-800">
            <li v-for="task in data.upcoming" :key="task.id">
              <button
                type="button"
                class="flex w-full items-center gap-3 px-5 py-3 text-left transition hover:bg-slate-50 dark:hover:bg-slate-800/50"
                @click="openTask(task)"
              >
                <span
                  class="size-2 shrink-0 rounded-full"
                  :style="{ backgroundColor: task.project.color }"
                  :title="task.project.name"
                />
                <span class="min-w-0 flex-1">
                  <span class="block truncate text-sm font-medium">{{ task.title }}</span>
                  <span class="block truncate text-xs text-slate-500">{{ task.project.name }}</span>
                </span>
                <PriorityBadge :priority="task.priority" class="hidden sm:inline-flex" />
                <DueDate v-if="task.dueDate" :date="task.dueDate" class="w-24 justify-end" />
              </button>
            </li>
          </ul>
          <p v-else class="px-5 pb-5 text-sm text-slate-500">
            No upcoming deadlines. Enjoy the calm.
          </p>
        </section>

        <section class="card p-5">
          <h2 class="mb-4 font-semibold">Project progress</h2>
          <ul class="space-y-4">
            <li v-for="p in data.projects" :key="p.id">
              <RouterLink :to="{ name: 'project-board', params: { id: p.id } }" class="group block">
                <div class="mb-1.5 flex items-center justify-between text-sm">
                  <span class="flex items-center gap-2 font-medium group-hover:text-brand-600">
                    <span class="size-2 rounded-full" :style="{ backgroundColor: p.color }" />
                    {{ p.name }}
                  </span>
                  <span class="text-xs text-slate-500 tabular-nums"
                    >{{ p.done }}/{{ p.total }}</span
                  >
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                  <div
                    class="h-full rounded-full transition-all duration-700"
                    :style="{ width: `${p.progress}%`, backgroundColor: p.color }"
                  />
                </div>
              </RouterLink>
            </li>
          </ul>
        </section>
      </div>
    </template>

    <TaskModal
      :open="modalOpen"
      :task="editing"
      @close="modalOpen = false"
      @saved="onChanged"
      @deleted="onChanged"
    />
  </div>
</template>
