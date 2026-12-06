export type TaskStatus = 'todo' | 'in_progress' | 'review' | 'done'
export type TaskPriority = 'low' | 'medium' | 'high' | 'urgent'

export const STATUSES: { value: TaskStatus; label: string }[] = [
  { value: 'todo', label: 'To do' },
  { value: 'in_progress', label: 'In progress' },
  { value: 'review', label: 'In review' },
  { value: 'done', label: 'Done' },
]

export const PRIORITIES: { value: TaskPriority; label: string }[] = [
  { value: 'urgent', label: 'Urgent' },
  { value: 'high', label: 'High' },
  { value: 'medium', label: 'Medium' },
  { value: 'low', label: 'Low' },
]

export interface User {
  id: number
  email: string
  fullName: string
  initials: string
  roles: string[]
  createdAt: string | null
}

export interface ProjectStats {
  total: number
  done: number
  overdue: number
  progress: number
}

export interface Project {
  id: number
  name: string
  description: string | null
  color: string
  archived: boolean
  createdAt: string
  updatedAt: string
  stats: ProjectStats
}

export type ProjectRef = Pick<Project, 'id' | 'name' | 'color'>

export interface Task {
  id: number
  project: ProjectRef
  title: string
  description: string | null
  status: TaskStatus
  priority: TaskPriority
  /** Y-m-d */
  dueDate: string | null
  position: number
  tags: string[]
  completedAt: string | null
  createdAt: string
  updatedAt: string
  overdue: boolean
}

export interface Paginated<T> {
  items: T[]
  meta: { page: number; limit: number; total: number; pages: number }
}

export interface Dashboard {
  totals: {
    tasks: number
    open: number
    done: number
    overdue: number
    dueToday: number
    projects: number
    completionRate: number
  }
  byStatus: Record<TaskStatus, number>
  byPriority: Record<TaskPriority, number>
  activity: { date: string; completed: number }[]
  upcoming: Task[]
  projects: (ProjectRef & ProjectStats)[]
}

export interface ProjectPayload {
  name?: string
  description?: string | null
  color?: string
  archived?: boolean
}

export interface TaskPayload {
  projectId?: number
  title?: string
  description?: string | null
  status?: TaskStatus
  priority?: TaskPriority
  dueDate?: string | null
  tags?: string[]
}

export type TaskSort =
  `${'' | '-'}${'createdAt' | 'updatedAt' | 'dueDate' | 'priority' | 'title' | 'position'}`

export interface TaskQuery {
  project?: number
  status?: TaskStatus[]
  priority?: TaskPriority
  due?: 'overdue' | 'today' | 'week' | 'none'
  q?: string
  tag?: string
  sort?: TaskSort
  page?: number
  limit?: number
}

export interface Violation {
  field: string
  message: string
}
