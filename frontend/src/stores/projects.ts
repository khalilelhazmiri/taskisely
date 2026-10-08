import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { projectsApi, type Project, type ProjectPayload } from '@/api'

/** Projects are needed everywhere (sidebar, filters, task forms), so they live in a shared store. */
export const useProjectsStore = defineStore('projects', () => {
  const projects = ref<Project[]>([])
  const loaded = ref(false)
  const loading = ref(false)

  const active = computed(() => projects.value.filter((p) => !p.archived))
  const archived = computed(() => projects.value.filter((p) => p.archived))

  function byId(id: number) {
    return projects.value.find((p) => p.id === id)
  }

  async function fetchAll() {
    loading.value = true
    try {
      projects.value = await projectsApi.list(true)
      loaded.value = true
    } finally {
      loading.value = false
    }
  }

  async function ensureLoaded() {
    if (!loaded.value) await fetchAll()
  }

  async function create(payload: ProjectPayload) {
    const project = await projectsApi.create(payload)
    projects.value.unshift(project)
    return project
  }

  async function update(id: number, payload: ProjectPayload) {
    const project = await projectsApi.update(id, payload)
    replace(project)
    return project
  }

  /** Re-fetches one project, e.g. to refresh its counters after task changes. */
  async function refresh(id: number) {
    replace(await projectsApi.get(id))
  }

  async function remove(id: number) {
    await projectsApi.remove(id)
    projects.value = projects.value.filter((p) => p.id !== id)
  }

  function replace(project: Project) {
    const index = projects.value.findIndex((p) => p.id === project.id)
    if (index === -1) projects.value.unshift(project)
    else projects.value[index] = project
  }

  function reset() {
    projects.value = []
    loaded.value = false
  }

  return {
    projects,
    active,
    archived,
    loaded,
    loading,
    byId,
    fetchAll,
    ensureLoaded,
    create,
    update,
    refresh,
    remove,
    reset,
  }
})
