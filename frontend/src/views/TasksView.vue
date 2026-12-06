<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ChevronLeft, ChevronRight, ListChecks, Plus, Search, X } from 'lucide-vue-next'
import {
  PRIORITIES,
  STATUSES,
  tasksApi,
  type Paginated,
  type Task,
  type TaskPriority,
  type TaskQuery,
  type TaskSort,
  type TaskStatus,
} from '@/api'
import { useProjectsStore } from '@/stores/projects'
import { useToastStore } from '@/stores/toast'
import { useDebounced } from '@/composables/useDebounced'
import PageHeader from '@/components/ui/PageHeader.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import PriorityBadge from '@/components/ui/PriorityBadge.vue'
import DueDate from '@/components/ui/DueDate.vue'
import TaskModal from '@/components/TaskModal.vue'
import { STATUS_COLORS } from '@/utils/status'

const route = useRoute()
const router = useRouter()
const projects = useProjectsStore()
const toast = useToastStore()

const SORTS: { value: TaskSort; label: string }[] = [
  { value: '-createdAt', label: 'Newest first' },
  { value: 'dueDate', label: 'Due date' },
  { value: '-priority', label: 'Priority' },
  { value: '-updatedAt', label: 'Recently updated' },
  { value: 'title', label: 'Title (A–Z)' },
]
const DUE_FILTERS = [
  { value: 'overdue', label: 'Overdue' },
  { value: 'today', label: 'Due today' },
  { value: 'week', label: 'Next 7 days' },
  { value: 'none', label: 'No due date' },
] as const

// Filters are mirrored in the URL so a filtered view can be bookmarked or shared.
const q = (key: string) =>
  typeof route.query[key] === 'string' ? (route.query[key] as string) : ''
const filters = reactive({
  q: q('q'),
  status: q('status') ? (q('status').split(',') as TaskStatus[]) : ([] as TaskStatus[]),
  priority: q('priority') as TaskPriority | '',
  project: q('project') ? Number(q('project')) : ('' as number | ''),
  due: q('due') as TaskQuery['due'] | '',
  tag: q('tag'),
  sort: (q('sort') || '-createdAt') as TaskSort,
  page: Number(q('page')) || 1,
})
const search = computed(() => filters.q)
const debouncedSearch = useDebounced(search, 300)

const result = ref<Paginated<Task> | null>(null)
const tags = ref<string[]>([])
const loading = ref(false)
const modalOpen = ref(false)
const editing = ref<Task | null>(null)
let controller: AbortController | null = null

const hasFilters = computed(
  () =>
    !!(
      filters.q ||
      filters.status.length ||
      filters.priority ||
      filters.project ||
      filters.due ||
      filters.tag
    ),
)

const query = computed<TaskQuery>(() => ({
  q: debouncedSearch.value || undefined,
  status: filters.status.length ? filters.status : undefined,
  priority: filters.priority || undefined,
  project: filters.project || undefined,
  due: filters.due || undefined,
  tag: filters.tag || undefined,
  sort: filters.sort,
  page: filters.page,
  limit: 15,
}))

async function load() {
  controller?.abort()
  controller = new AbortController()
  loading.value = true
  try {
    result.value = await tasksApi.list(query.value, controller.signal)
  } catch (e) {
    if (!(e instanceof DOMException && e.name === 'AbortError')) toast.error(e)
  } finally {
    loading.value = false
  }
}

watch(query, (value) => {
  const urlQuery: Record<string, string> = {}
  if (value.q) urlQuery.q = value.q
  if (value.status) urlQuery.status = value.status.join(',')
  if (value.priority) urlQuery.priority = value.priority
  if (value.project) urlQuery.project = String(value.project)
  if (value.due) urlQuery.due = value.due
  if (value.tag) urlQuery.tag = value.tag
  if (value.sort && value.sort !== '-createdAt') urlQuery.sort = value.sort
  if (value.page && value.page > 1) urlQuery.page = String(value.page)
  router.replace({ query: urlQuery })
  load()
})

// any filter change brings you back to page 1
watch(
  () => [
    debouncedSearch.value,
    filters.status.join(),
    filters.priority,
    filters.project,
    filters.due,
    filters.tag,
    filters.sort,
  ],
  () => (filters.page = 1),
)

onMounted(() => {
  load()
  tasksApi
    .tags()
    .then((t) => (tags.value = t))
    .catch(() => {})
})

function toggleStatus(status: TaskStatus) {
  filters.status = filters.status.includes(status)
    ? filters.status.filter((s) => s !== status)
    : [...filters.status, status]
}

function clearFilters() {
  Object.assign(filters, {
    q: '',
    status: [],
    priority: '',
    project: '',
    due: '',
    tag: '',
    page: 1,
  })
}

function open(task: Task | null) {
  editing.value = task
  modalOpen.value = true
}

async function toggleDone(task: Task) {
  try {
    const updated = await tasksApi.update(task.id, {
      status: task.status === 'done' ? 'todo' : 'done',
    })
    if (result.value)
      result.value.items = result.value.items.map((t) => (t.id === updated.id ? updated : t))
    projects.refresh(task.project.id).catch(() => {})
  } catch (e) {
    toast.error(e)
  }
}

function onChanged(task: Task) {
  load()
  projects.refresh(task.project.id).catch(() => {})
  tasksApi
    .tags()
    .then((t) => (tags.value = t))
    .catch(() => {})
}
</script>

<template>
  <div class="mx-auto max-w-7xl p-4 sm:p-6 lg:p-8">
    <PageHeader
      title="My tasks"
      :subtitle="result ? `${result.meta.total} task${result.meta.total === 1 ? '' : 's'}` : ' '"
    >
      <button
        type="button"
        class="btn-primary"
        :disabled="!projects.active.length"
        @click="open(null)"
      >
        <Plus class="size-4" /> New task
      </button>
    </PageHeader>

    <div class="card mb-4 space-y-3 p-4">
      <div class="flex flex-wrap gap-2">
        <div class="relative min-w-56 flex-1">
          <Search
            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
          />
          <input
            v-model="filters.q"
            type="search"
            class="input pl-9"
            placeholder="Search title or description…"
            aria-label="Search tasks"
          />
        </div>
        <select v-model="filters.project" class="input w-auto" aria-label="Project">
          <option value="">All projects</option>
          <option v-for="p in projects.projects" :key="p.id" :value="p.id">
            {{ p.name }}{{ p.archived ? ' (archived)' : '' }}
          </option>
        </select>
        <select v-model="filters.priority" class="input w-auto" aria-label="Priority">
          <option value="">Any priority</option>
          <option v-for="p in PRIORITIES" :key="p.value" :value="p.value">{{ p.label }}</option>
        </select>
        <select v-model="filters.due" class="input w-auto" aria-label="Due date">
          <option value="">Any due date</option>
          <option v-for="d in DUE_FILTERS" :key="d.value" :value="d.value">{{ d.label }}</option>
        </select>
        <select v-if="tags.length" v-model="filters.tag" class="input w-auto" aria-label="Tag">
          <option value="">Any tag</option>
          <option v-for="t in tags" :key="t" :value="t">#{{ t }}</option>
        </select>
        <select v-model="filters.sort" class="input w-auto" aria-label="Sort">
          <option v-for="s in SORTS" :key="s.value" :value="s.value">{{ s.label }}</option>
        </select>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button
          v-for="s in STATUSES"
          :key="s.value"
          type="button"
          :aria-pressed="filters.status.includes(s.value)"
          :class="[
            'inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium transition',
            filters.status.includes(s.value)
              ? 'border-transparent bg-slate-900 text-white dark:bg-white dark:text-slate-900'
              : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800',
          ]"
          @click="toggleStatus(s.value)"
        >
          <span class="size-2 rounded-full" :style="{ backgroundColor: STATUS_COLORS[s.value] }" />
          {{ s.label }}
        </button>
        <button
          v-if="hasFilters"
          type="button"
          class="btn-ghost ml-auto px-2 py-1 text-xs"
          @click="clearFilters"
        >
          <X class="size-3.5" /> Clear filters
        </button>
      </div>
    </div>

    <div class="card overflow-hidden">
      <div v-if="loading && !result" class="divide-y divide-slate-100 dark:divide-slate-800">
        <div v-for="n in 6" :key="n" class="h-16 animate-pulse bg-slate-50 dark:bg-slate-900" />
      </div>

      <EmptyState
        v-else-if="result && !result.items.length"
        :icon="ListChecks"
        :title="hasFilters ? 'No tasks match these filters' : 'No tasks yet'"
        :description="
          hasFilters
            ? 'Try removing a filter or searching for something else.'
            : 'Create a task, or open a project board to get started.'
        "
      >
        <button v-if="hasFilters" type="button" class="btn-secondary" @click="clearFilters">
          Clear filters
        </button>
      </EmptyState>

      <ul
        v-else-if="result"
        :class="[
          'divide-y divide-slate-100 transition-opacity dark:divide-slate-800',
          loading && 'opacity-60',
        ]"
      >
        <li
          v-for="task in result.items"
          :key="task.id"
          class="flex items-center gap-3 px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-800/40"
        >
          <input
            type="checkbox"
            class="size-4 shrink-0 rounded border-slate-300 accent-brand-600"
            :checked="task.status === 'done'"
            :aria-label="`Mark ${task.title} as ${task.status === 'done' ? 'not done' : 'done'}`"
            @change="toggleDone(task)"
          />
          <button type="button" class="min-w-0 flex-1 text-left" @click="open(task)">
            <span
              :class="[
                'block truncate text-sm font-medium',
                task.status === 'done' && 'text-slate-400 line-through',
              ]"
              >{{ task.title }}</span
            >
            <span class="mt-0.5 flex items-center gap-2 text-xs text-slate-500">
              <span class="inline-flex items-center gap-1.5">
                <span
                  class="size-2 rounded-full"
                  :style="{ backgroundColor: task.project.color }"
                />
                {{ task.project.name }}
              </span>
              <span v-for="tag in task.tags.slice(0, 3)" :key="tag" class="hidden sm:inline"
                >#{{ tag }}</span
              >
            </span>
          </button>
          <span class="hidden w-24 text-xs text-slate-500 md:inline">{{
            STATUSES.find((s) => s.value === task.status)?.label
          }}</span>
          <PriorityBadge :priority="task.priority" class="hidden sm:inline-flex" />
          <span class="w-24 text-right">
            <DueDate v-if="task.dueDate" :date="task.dueDate" :done="task.status === 'done'" />
          </span>
        </li>
      </ul>

      <footer
        v-if="result && result.meta.pages > 1"
        class="flex items-center justify-between border-t border-slate-200 px-4 py-3 text-sm dark:border-slate-800"
      >
        <span class="text-slate-500">Page {{ result.meta.page }} of {{ result.meta.pages }}</span>
        <div class="flex gap-2">
          <button
            type="button"
            class="btn-secondary px-2.5 py-1.5"
            :disabled="filters.page <= 1"
            aria-label="Previous page"
            @click="filters.page--"
          >
            <ChevronLeft class="size-4" />
          </button>
          <button
            type="button"
            class="btn-secondary px-2.5 py-1.5"
            :disabled="filters.page >= result.meta.pages"
            aria-label="Next page"
            @click="filters.page++"
          >
            <ChevronRight class="size-4" />
          </button>
        </div>
      </footer>
    </div>

    <TaskModal
      :open="modalOpen"
      :task="editing"
      @close="modalOpen = false"
      @saved="onChanged"
      @deleted="onChanged"
    />
  </div>
</template>
