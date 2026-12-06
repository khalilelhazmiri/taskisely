<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { Trash2 } from 'lucide-vue-next'
import BaseModal from './ui/BaseModal.vue'
import {
  ApiError,
  PRIORITIES,
  STATUSES,
  tasksApi,
  type Task,
  type TaskPriority,
  type TaskStatus,
} from '@/api'
import { useProjectsStore } from '@/stores/projects'
import { useToastStore } from '@/stores/toast'
import { useConfirm } from '@/composables/useConfirm'
import { relativeTime } from '@/utils/date'

const props = defineProps<{
  open: boolean
  /** Task to edit; null to create one. */
  task: Task | null
  defaultProjectId?: number
  defaultStatus?: TaskStatus
}>()

const emit = defineEmits<{
  close: []
  saved: [task: Task, created: boolean]
  deleted: [task: Task]
}>()

const projects = useProjectsStore()
const toast = useToastStore()
const confirm = useConfirm()

const form = reactive({
  title: '',
  description: '',
  projectId: 0,
  status: 'todo' as TaskStatus,
  priority: 'medium' as TaskPriority,
  dueDate: '',
  tags: [] as string[],
})
const tagInput = ref('')
const errors = ref<Record<string, string>>({})
const saving = ref(false)

const isEdit = computed(() => props.task !== null)

watch(
  () => props.open,
  (open) => {
    if (!open) return
    errors.value = {}
    tagInput.value = ''
    const t = props.task
    Object.assign(form, {
      title: t?.title ?? '',
      description: t?.description ?? '',
      projectId: t?.project.id ?? props.defaultProjectId ?? projects.active[0]?.id ?? 0,
      status: t?.status ?? props.defaultStatus ?? 'todo',
      priority: t?.priority ?? 'medium',
      dueDate: t?.dueDate ?? '',
      tags: [...(t?.tags ?? [])],
    })
  },
  { immediate: true },
)

function addTag() {
  const tag = tagInput.value.trim().toLowerCase().replace(/^#/, '')
  if (tag && !form.tags.includes(tag) && form.tags.length < 10) form.tags.push(tag)
  tagInput.value = ''
}

function onTagKeydown(event: KeyboardEvent) {
  if (event.key === 'Enter' || event.key === ',') {
    event.preventDefault()
    addTag()
  } else if (event.key === 'Backspace' && !tagInput.value) {
    form.tags.pop()
  }
}

async function submit() {
  if (tagInput.value) addTag()
  saving.value = true
  errors.value = {}
  const payload = {
    projectId: form.projectId,
    title: form.title,
    description: form.description,
    status: form.status,
    priority: form.priority,
    dueDate: form.dueDate || null,
    tags: form.tags,
  }
  try {
    const saved = props.task
      ? await tasksApi.update(props.task.id, payload)
      : await tasksApi.create(payload)
    emit('saved', saved, !props.task)
    toast.success(props.task ? 'Task updated' : 'Task created')
    emit('close')
  } catch (e) {
    if (e instanceof ApiError && e.status === 422) errors.value = e.fieldErrors
    else toast.error(e)
  } finally {
    saving.value = false
  }
}

async function remove() {
  const task = props.task
  if (!task) return
  const ok = await confirm({
    title: 'Delete task?',
    message: `"${task.title}" will be permanently deleted.`,
    confirmLabel: 'Delete',
    danger: true,
  })
  if (!ok) return
  try {
    await tasksApi.remove(task.id)
    emit('deleted', task)
    toast.success('Task deleted')
    emit('close')
  } catch (e) {
    toast.error(e)
  }
}
</script>

<template>
  <BaseModal
    :open="open"
    :title="isEdit ? 'Edit task' : 'New task'"
    size="lg"
    @close="emit('close')"
  >
    <form id="task-form" class="space-y-4" novalidate @submit.prevent="submit">
      <div>
        <label class="label" for="task-title">Title</label>
        <input
          id="task-title"
          v-model="form.title"
          :class="['input', errors.title && 'input-error']"
          placeholder="What needs to be done?"
          maxlength="200"
          required
        />
        <p v-if="errors.title" class="mt-1 text-xs text-rose-600">{{ errors.title }}</p>
      </div>

      <div>
        <label class="label" for="task-description">Description</label>
        <textarea
          id="task-description"
          v-model="form.description"
          rows="4"
          class="input resize-y"
          placeholder="Add details, links, acceptance criteria…"
        />
      </div>

      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label class="label" for="task-project">Project</label>
          <select
            id="task-project"
            v-model.number="form.projectId"
            :class="['input', errors.projectId && 'input-error']"
          >
            <option v-for="p in projects.active" :key="p.id" :value="p.id">{{ p.name }}</option>
          </select>
          <p v-if="errors.projectId" class="mt-1 text-xs text-rose-600">{{ errors.projectId }}</p>
        </div>
        <div>
          <label class="label" for="task-due">Due date</label>
          <input
            id="task-due"
            v-model="form.dueDate"
            type="date"
            :class="['input', errors.dueDate && 'input-error']"
          />
          <p v-if="errors.dueDate" class="mt-1 text-xs text-rose-600">{{ errors.dueDate }}</p>
        </div>
        <div>
          <label class="label" for="task-status">Status</label>
          <select id="task-status" v-model="form.status" class="input">
            <option v-for="s in STATUSES" :key="s.value" :value="s.value">{{ s.label }}</option>
          </select>
        </div>
        <div>
          <label class="label" for="task-priority">Priority</label>
          <select id="task-priority" v-model="form.priority" class="input">
            <option v-for="p in PRIORITIES" :key="p.value" :value="p.value">{{ p.label }}</option>
          </select>
        </div>
      </div>

      <div>
        <label class="label" for="task-tags">Tags</label>
        <div class="input flex flex-wrap items-center gap-1.5 py-1.5">
          <span
            v-for="tag in form.tags"
            :key="tag"
            class="inline-flex items-center gap-1 rounded bg-brand-50 px-1.5 py-0.5 text-xs text-brand-700 dark:bg-brand-500/15 dark:text-brand-100"
          >
            #{{ tag }}
            <button
              type="button"
              class="hover:text-rose-600"
              :aria-label="`Remove tag ${tag}`"
              @click="form.tags = form.tags.filter((t) => t !== tag)"
            >
              ×
            </button>
          </span>
          <input
            id="task-tags"
            v-model="tagInput"
            class="min-w-24 flex-1 bg-transparent py-0.5 text-sm outline-none"
            placeholder="Type and press Enter"
            maxlength="30"
            @keydown="onTagKeydown"
            @blur="addTag"
          />
        </div>
      </div>

      <p v-if="task" class="text-xs text-slate-400">
        Created {{ relativeTime(task.createdAt) }} · Updated {{ relativeTime(task.updatedAt) }}
      </p>
    </form>

    <template #footer>
      <button
        v-if="task"
        type="button"
        class="btn-ghost mr-auto text-rose-600 dark:text-rose-400"
        @click="remove"
      >
        <Trash2 class="size-4" /> Delete
      </button>
      <button type="button" class="btn-secondary" @click="emit('close')">Cancel</button>
      <button
        type="submit"
        form="task-form"
        class="btn-primary"
        :disabled="saving || !form.projectId"
      >
        {{ saving ? 'Saving…' : isEdit ? 'Save changes' : 'Create task' }}
      </button>
    </template>
  </BaseModal>
</template>
