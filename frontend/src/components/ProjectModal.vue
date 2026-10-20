<script setup lang="ts">
import { reactive, ref, watch } from 'vue'
import { Check } from 'lucide-vue-next'
import BaseModal from './ui/BaseModal.vue'
import { ApiError, type Project } from '@/api'
import { useProjectsStore } from '@/stores/projects'
import { useToastStore } from '@/stores/toast'

const props = defineProps<{ open: boolean; project: Project | null }>()
const emit = defineEmits<{ close: []; saved: [project: Project] }>()

const COLORS = [
  '#6366f1',
  '#8b5cf6',
  '#ec4899',
  '#ef4444',
  '#f59e0b',
  '#10b981',
  '#14b8a6',
  '#0ea5e9',
  '#64748b',
]

const store = useProjectsStore()
const toast = useToastStore()
const form = reactive({ name: '', description: '', color: COLORS[0]! })
const errors = ref<Record<string, string>>({})
const saving = ref(false)

watch(
  () => props.open,
  (open) => {
    if (!open) return
    errors.value = {}
    form.name = props.project?.name ?? ''
    form.description = props.project?.description ?? ''
    form.color = props.project?.color ?? COLORS[0]!
  },
  { immediate: true },
)

async function submit() {
  saving.value = true
  errors.value = {}
  try {
    const payload = { name: form.name, description: form.description, color: form.color }
    const project = props.project
      ? await store.update(props.project.id, payload)
      : await store.create(payload)
    toast.success(props.project ? 'Project updated' : 'Project created')
    emit('saved', project)
    emit('close')
  } catch (e) {
    if (e instanceof ApiError && e.status === 422) errors.value = e.fieldErrors
    else toast.error(e)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <BaseModal :open="open" :title="project ? 'Edit project' : 'New project'" @close="emit('close')">
    <form id="project-form" class="space-y-4" novalidate @submit.prevent="submit">
      <div>
        <label class="label" for="project-name">Name</label>
        <input
          id="project-name"
          v-model="form.name"
          :class="['input', errors.name && 'input-error']"
          placeholder="e.g. Website redesign"
          maxlength="120"
        />
        <p v-if="errors.name" class="mt-1 text-xs text-rose-600">{{ errors.name }}</p>
      </div>
      <div>
        <label class="label" for="project-description">Description</label>
        <textarea
          id="project-description"
          v-model="form.description"
          rows="3"
          class="input resize-y"
        />
      </div>
      <fieldset>
        <legend class="label">Color</legend>
        <div class="flex flex-wrap gap-2">
          <button
            v-for="color in COLORS"
            :key="color"
            type="button"
            class="flex size-8 items-center justify-center rounded-full ring-offset-2 transition hover:scale-110 dark:ring-offset-slate-900"
            :class="form.color === color && 'ring-2 ring-slate-400'"
            :style="{ backgroundColor: color }"
            :aria-label="`Color ${color}`"
            :aria-pressed="form.color === color"
            @click="form.color = color"
          >
            <Check v-if="form.color === color" class="size-4 text-white" />
          </button>
        </div>
        <p v-if="errors.color" class="mt-1 text-xs text-rose-600">{{ errors.color }}</p>
      </fieldset>
    </form>
    <template #footer>
      <button type="button" class="btn-secondary" @click="emit('close')">Cancel</button>
      <button type="submit" form="project-form" class="btn-primary" :disabled="saving">
        {{ saving ? 'Saving…' : project ? 'Save changes' : 'Create project' }}
      </button>
    </template>
  </BaseModal>
</template>
