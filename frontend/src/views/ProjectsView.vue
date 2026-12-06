<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { Archive, ArchiveRestore, FolderKanban, Pencil, Plus, Trash2 } from 'lucide-vue-next'
import type { Project } from '@/api'
import { useProjectsStore } from '@/stores/projects'
import { useToastStore } from '@/stores/toast'
import { useConfirm } from '@/composables/useConfirm'
import PageHeader from '@/components/ui/PageHeader.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import ProjectModal from '@/components/ProjectModal.vue'

const store = useProjectsStore()
const toast = useToastStore()
const confirm = useConfirm()

const showArchived = ref(false)
const modalOpen = ref(false)
const editing = ref<Project | null>(null)

const list = computed(() => (showArchived.value ? store.archived : store.active))

function open(project: Project | null) {
  editing.value = project
  modalOpen.value = true
}

async function toggleArchive(project: Project) {
  try {
    await store.update(project.id, { archived: !project.archived })
    toast.success(project.archived ? 'Project restored' : 'Project archived')
  } catch (e) {
    toast.error(e)
  }
}

async function remove(project: Project) {
  const ok = await confirm({
    title: 'Delete project?',
    message: `"${project.name}" and its ${project.stats.total} task(s) will be permanently deleted.`,
    confirmLabel: 'Delete project',
    danger: true,
  })
  if (!ok) return
  try {
    await store.remove(project.id)
    toast.success('Project deleted')
  } catch (e) {
    toast.error(e)
  }
}
</script>

<template>
  <div class="mx-auto max-w-7xl p-4 sm:p-6 lg:p-8">
    <PageHeader
      title="Projects"
      :subtitle="`${store.active.length} active · ${store.archived.length} archived`"
    >
      <div
        class="flex rounded-lg border border-slate-200 p-0.5 text-sm dark:border-slate-700"
        role="tablist"
      >
        <button
          v-for="tab in [
            { label: 'Active', value: false },
            { label: 'Archived', value: true },
          ]"
          :key="tab.label"
          type="button"
          role="tab"
          :aria-selected="showArchived === tab.value"
          :class="[
            'rounded-md px-3 py-1 font-medium transition',
            showArchived === tab.value
              ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900'
              : 'text-slate-500',
          ]"
          @click="showArchived = tab.value"
        >
          {{ tab.label }}
        </button>
      </div>
      <button type="button" class="btn-primary" @click="open(null)">
        <Plus class="size-4" /> New project
      </button>
    </PageHeader>

    <div v-if="store.loading && !store.loaded" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <div v-for="n in 3" :key="n" class="card h-44 animate-pulse" />
    </div>

    <div v-else-if="!list.length" class="card">
      <EmptyState
        :icon="FolderKanban"
        :title="showArchived ? 'No archived projects' : 'No projects yet'"
        :description="
          showArchived
            ? 'Archived projects show up here.'
            : 'Create your first project to start organising tasks.'
        "
      >
        <button v-if="!showArchived" type="button" class="btn-primary" @click="open(null)">
          <Plus class="size-4" /> New project
        </button>
      </EmptyState>
    </div>

    <ul v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <li v-for="p in list" :key="p.id" class="card group relative flex flex-col overflow-hidden">
        <div class="h-1.5" :style="{ backgroundColor: p.color }" />
        <div class="flex flex-1 flex-col p-5">
          <div class="flex items-start justify-between gap-2">
            <RouterLink
              :to="{ name: 'project-board', params: { id: p.id } }"
              class="font-semibold after:absolute after:inset-0 hover:text-brand-600"
            >
              {{ p.name }}
            </RouterLink>
            <div
              class="relative z-10 flex gap-0.5 opacity-100 transition sm:opacity-0 sm:group-focus-within:opacity-100 sm:group-hover:opacity-100"
            >
              <button
                type="button"
                class="btn-ghost p-1.5"
                aria-label="Edit project"
                @click="open(p)"
              >
                <Pencil class="size-4" />
              </button>
              <button
                type="button"
                class="btn-ghost p-1.5"
                :aria-label="p.archived ? 'Restore project' : 'Archive project'"
                @click="toggleArchive(p)"
              >
                <component :is="p.archived ? ArchiveRestore : Archive" class="size-4" />
              </button>
              <button
                type="button"
                class="btn-ghost p-1.5 text-rose-600"
                aria-label="Delete project"
                @click="remove(p)"
              >
                <Trash2 class="size-4" />
              </button>
            </div>
          </div>
          <p class="mt-1 line-clamp-2 flex-1 text-sm text-slate-500 dark:text-slate-400">
            {{ p.description || 'No description' }}
          </p>
          <div class="mt-5">
            <div class="mb-1.5 flex justify-between text-xs text-slate-500">
              <span>{{ p.stats.done }} of {{ p.stats.total }} tasks done</span>
              <span v-if="p.stats.overdue" class="font-medium text-rose-600"
                >{{ p.stats.overdue }} overdue</span
              >
            </div>
            <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
              <div
                class="h-full rounded-full"
                :style="{ width: `${p.stats.progress}%`, backgroundColor: p.color }"
              />
            </div>
          </div>
        </div>
      </li>
    </ul>

    <ProjectModal :open="modalOpen" :project="editing" @close="modalOpen = false" />
  </div>
</template>
