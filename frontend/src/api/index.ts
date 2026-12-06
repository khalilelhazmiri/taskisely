import { http } from './client'
import type {
  Dashboard,
  Paginated,
  Project,
  ProjectPayload,
  Task,
  TaskPayload,
  TaskQuery,
  TaskStatus,
  User,
} from './types'

export const authApi = {
  login: (email: string, password: string) =>
    http.post<{ token: string; expiresIn: number }>('/api/auth/login', { email, password }),
  register: (payload: { email: string; password: string; fullName: string }) =>
    http.post<{ token: string; user: User }>('/api/auth/register', payload),
  me: () => http.get<User>('/api/me'),
  updateProfile: (payload: { fullName?: string; currentPassword?: string; newPassword?: string }) =>
    http.patch<User>('/api/me', payload),
}

export const projectsApi = {
  list: (archived = false) =>
    http.get<Project[]>('/api/projects', { archived: archived ? 1 : undefined }),
  get: (id: number) => http.get<Project>(`/api/projects/${id}`),
  create: (payload: ProjectPayload) => http.post<Project>('/api/projects', payload),
  update: (id: number, payload: ProjectPayload) =>
    http.patch<Project>(`/api/projects/${id}`, payload),
  remove: (id: number) => http.delete(`/api/projects/${id}`),
}

export const tasksApi = {
  list: (query: TaskQuery = {}, signal?: AbortSignal) =>
    http.get<Paginated<Task>>('/api/tasks', { ...query }, signal),
  tags: () => http.get<string[]>('/api/tasks/tags'),
  get: (id: number) => http.get<Task>(`/api/tasks/${id}`),
  create: (payload: TaskPayload & { projectId: number; title: string }) =>
    http.post<Task>('/api/tasks', payload),
  update: (id: number, payload: TaskPayload) => http.patch<Task>(`/api/tasks/${id}`, payload),
  move: (id: number, status: TaskStatus, position: number) =>
    http.post<Task>(`/api/tasks/${id}/move`, { status, position }),
  remove: (id: number) => http.delete(`/api/tasks/${id}`),
}

export const dashboardApi = {
  get: () => http.get<Dashboard>('/api/dashboard'),
}

export { ApiError } from './client'
export * from './types'
