<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { ChevronLeft, FolderX, Plus, Search } from 'lucide-vue-next'
import {
  ApiError,
  PRIORITIES,
  STATUSES,
  projectsApi,
  tasksApi,
  type Project,
  type Task,
  type TaskPriority,
  type TaskStatus,
} from '@/api'
import { useProjectsStore } from '@/stores/projects'
import { useToastStore } from '@/stores/toast'
import { groupByStatus, moveTask, toFullIndex, type Columns } from '@/utils/board'
import { STATUS_COLORS } from '@/utils/status'
import PageHeader from '@/components/ui/PageHeader.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import TaskCard from '@/components/TaskCard.vue'
import TaskModal from '@/components/TaskModal.vue'

const props = defineProps<{ id: number }>()

const projects = useProjectsStore()
const toast = useToastStore()

const project = ref<Project | null>(null)
const columns = ref<Columns>(groupByStatus([]))
const loading = ref(true)
const notFound = ref(false)

const search = ref('')
const priority = ref<TaskPriority | ''>('')

const modalOpen = ref(false)
const editing = ref<Task | null>(null)
const newTaskStatus = ref<TaskStatus>('todo')

const quickAdd = ref<Record<TaskStatus, string>>({
  todo: '',
  in_progress: '',
  review: '',
  done: '',
})

// drag & drop state
const draggingId = ref<number | null>(null)
const dropTarget = ref<{ status: TaskStatus; index: number } | null>(null)

const filtering = computed(() => search.value.trim() !== '' || priority.value !== '')

const visible = computed<Columns>(() => {
  if (!filtering.value) return columns.value
  const q = search.value.trim().toLowerCase()
  const match = (t: Task) =>
    (!q || t.title.toLowerCase().includes(q) || t.tags.some((tag) => tag.includes(q))) &&
    (!priority.value || t.priority === priority.value)
  return Object.fromEntries(
    Object.entries(columns.value).map(([k, list]) => [k, list.filter(match)]),
  ) as Columns
})

const total = computed(() => Object.values(columns.value).flat().length)

async function load() {
  loading.value = true
  notFound.value = false
  try {
    const [p, tasks] = await Promise.all([
      projectsApi.get(props.id),
      tasksApi.list({ project: props.id, sort: 'position', limit: 100 }),
    ])
    project.value = p
    columns.value = groupByStatus(tasks.items)
  } catch (e) {
    if (e instanceof ApiError && (e.status === 404 || e.status === 403)) notFound.value = true
    else toast.error(e)
  } finally {
    loading.value = false
  }
}

watch(() => props.id, load, { immediate: true })

function refreshCounters() {
  projects.refresh(props.id).catch(() => {})
}

// ---- drag & drop (native HTML5 API) ----
function onDragStart(event: DragEvent, task: Task) {
  draggingId.value = task.id
  event.dataTransfer?.setData('text/plain', String(task.id))
  if (event.dataTransfer) event.dataTransfer.effectAllowed = 'move'
}

function onDragOver(event: DragEvent, status: TaskStatus) {
  if (draggingId.value === null) return
  event.preventDefault()
  const list = event.currentTarget as HTMLElement
  const cards = [...list.querySelectorAll<HTMLElement>('[data-task-id]')].filter(
    (el) => Number(el.dataset.taskId) !== draggingId.value,
  )
  // drop before the first card whose vertical middle is below the cursor
  let index = cards.findIndex((el) => {
    const rect = el.getBoundingClientRect()
    return event.clientY < rect.top + rect.height / 2
  })
  if (index === -1) index = cards.length
  dropTarget.value = { status, index }
}

function onDragEnd() {
  draggingId.value = null
  dropTarget.value = null
}

async function onDrop(status: TaskStatus) {
  const id = draggingId.value
  const target = dropTarget.value
  onDragEnd()
  if (id === null || !target) return

  const index = toFullIndex(columns.value[status], visible.value[status], target.index, id)
  const before = columns.value
  const current = Object.values(before)
    .flat()
    .find((t) => t.id === id)
  // dropped back where it was: nothing to do
  if (current?.status === status && before[status].findIndex((t) => t.id === id) === index) return

  columns.value = moveTask(before, id, status, index)
  try {
    const updated = await tasksApi.move(id, status, index)
    replaceTask(updated)
    if (current?.status !== status) refreshCounters()
  } catch (e) {
    columns.value = before
    toast.error(e)
  }
}

function placeholderAt(status: TaskStatus, index: number) {
  return dropTarget.value?.status === status && dropTarget.value.index === index
}

/** Index of a card among the visible cards of its column, ignoring the dragged one. */
function slotIndex(status: TaskStatus, taskId: number) {
  return visible.value[status]
    .filter((t) => t.id !== draggingId.value)
    .findIndex((t) => t.id === taskId)
}

function slotCount(status: TaskStatus) {
  return visible.value[status].filter((t) => t.id !== draggingId.value).length
}

// ---- task CRUD ----
function replaceTask(task: Task) {
  // keep server-side fields (completedAt, updatedAt…) in sync without reordering the board
  const next = { ...columns.value }
  for (const key of Object.keys(next) as TaskStatus[]) {
    next[key] = next[key].map((t) =>
      t.id === task.id ? { ...task, status: key, position: t.position } : t,
    )
  }
  columns.value = next
}

function openTask(task: Task | null, status: TaskStatus = 'todo') {
  editing.value = task
  newTaskStatus.value = status
  modalOpen.value = true
}

async function onSaved(task: Task) {
  if (task.project.id !== props.id) {
    // moved to another project
    columns.value = groupByStatus(
      Object.values(columns.value)
        .flat()
        .filter((t) => t.id !== task.id),
    )
    projects.refresh(task.project.id).catch(() => {})
  } else {
    const others = Object.values(columns.value)
      .flat()
      .filter((t) => t.id !== task.id)
    columns.value = groupByStatus([...others, task])
  }
  refreshCounters()
}

function onDeleted(task: Task) {
  columns.value = groupByStatus(
    Object.values(columns.value)
      .flat()
      .filter((t) => t.id !== task.id),
  )
  refreshCounters()
}

async function addQuick(status: TaskStatus) {
  const title = quickAdd.value[status].trim()
  if (!title) return
  quickAdd.value[status] = ''
  try {
    const task = await tasksApi.create({ projectId: props.id, title, status })
    columns.value = groupByStatus([...Object.values(columns.value).flat(), task])
    refreshCounters()
  } catch (e) {
    quickAdd.value[status] = title
    toast.error(e)
  }
}
</script>

<template>
  <div class="flex h-full min-h-screen flex-col p-4 sm:p-6 lg:p-8">
    <div
      v-if="loading && !project"
      class="grid flex-1 grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4"
    >
      <div
        v-for="n in 4"
        :key="n"
        class="h-96 animate-pulse rounded-xl bg-slate-200/60 dark:bg-slate-800/60"
      />
    </div>

    <div v-else-if="notFound" class="card mx-auto mt-10 w-full max-w-lg">
      <EmptyState
        :icon="FolderX"
        title="Project not found"
        description="It may have been deleted, or it belongs to someone else."
      >
        <RouterLink :to="{ name: 'projects' }" class="btn-primary">Back to projects</RouterLink>
      </EmptyState>
    </div>

    <template v-else-if="project">
      <PageHeader :title="project.name" :subtitle="project.description ?? `${total} tasks`">
        <template #before>
          <RouterLink
            :to="{ name: 'projects' }"
            class="mb-2 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-800 dark:hover:text-slate-200"
          >
            <ChevronLeft class="size-4" /> Projects
          </RouterLink>
        </template>
        <div class="relative">
          <Search
            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
          />
          <input
            v-model="search"
            type="search"
            class="input w-48 pl-9 sm:w-56"
            placeholder="Filter cards…"
            aria-label="Filter cards"
          />
        </div>
        <select v-model="priority" class="input w-36" aria-label="Filter by priority">
          <option value="">All priorities</option>
          <option v-for="p in PRIORITIES" :key="p.value" :value="p.value">{{ p.label }}</option>
        </select>
        <button type="button" class="btn-primary" @click="openTask(null)">
          <Plus class="size-4" /> New task
        </button>
      </PageHeader>

      <div
        class="-mx-4 flex flex-1 gap-4 overflow-x-auto px-4 pb-4 sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8"
      >
        <section
          v-for="s in STATUSES"
          :key="s.value"
          class="flex w-72 shrink-0 flex-col rounded-xl bg-slate-100/80 dark:bg-slate-900/60"
          :aria-label="s.label"
        >
          <header class="flex items-center gap-2 px-3 pt-3 pb-2">
            <span
              class="size-2.5 rounded-full"
              :style="{ backgroundColor: STATUS_COLORS[s.value] }"
            />
            <h2 class="text-sm font-semibold">{{ s.label }}</h2>
            <span
              class="rounded-full bg-white px-2 text-xs text-slate-500 tabular-nums dark:bg-slate-800"
            >
              {{ visible[s.value].length }}
            </span>
            <button
              type="button"
              class="btn-ghost ml-auto p-1"
              :aria-label="`Add task to ${s.label}`"
              @click="openTask(null, s.value)"
            >
              <Plus class="size-4" />
            </button>
          </header>

          <div
            class="flex min-h-24 flex-1 flex-col gap-2 px-2 pb-2 transition-colors"
            :class="dropTarget?.status === s.value && 'bg-brand-50/60 dark:bg-brand-500/5'"
            @dragover="onDragOver($event, s.value)"
            @drop.prevent="onDrop(s.value)"
          >
            <template v-for="task in visible[s.value]" :key="task.id">
              <div
                v-if="task.id !== draggingId && placeholderAt(s.value, slotIndex(s.value, task.id))"
                class="h-1 rounded-full bg-brand-500"
              />
              <TaskCard
                :task="task"
                :data-task-id="task.id"
                :class="task.id === draggingId && 'opacity-40'"
                draggable="true"
                @dragstart="onDragStart($event, task)"
                @dragend="onDragEnd"
                @open="openTask"
              />
            </template>
            <div
              v-if="placeholderAt(s.value, slotCount(s.value))"
              class="h-1 rounded-full bg-brand-500"
            />
            <p
              v-if="!visible[s.value].length && !dropTarget"
              class="py-6 text-center text-xs text-slate-400"
            >
              {{ filtering ? 'No matching tasks' : 'Drop tasks here' }}
            </p>
          </div>

          <form class="px-2 pb-2" @submit.prevent="addQuick(s.value)">
            <input
              v-model="quickAdd[s.value]"
              class="w-full rounded-lg border border-transparent bg-transparent px-2.5 py-1.5 text-sm placeholder:text-slate-400 hover:bg-white focus:border-brand-500 focus:bg-white focus:outline-none dark:hover:bg-slate-800 dark:focus:bg-slate-800"
              placeholder="+ Add a task"
              :aria-label="`Quick add to ${s.label}`"
              maxlength="200"
            />
          </form>
        </section>
      </div>
    </template>

    <TaskModal
      :open="modalOpen"
      :task="editing"
      :default-project-id="id"
      :default-status="newTaskStatus"
      @close="modalOpen = false"
      @saved="onSaved"
      @deleted="onDeleted"
    />
  </div>
</template>
