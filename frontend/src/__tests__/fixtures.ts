import type { Task } from '@/api'

export function makeTask(overrides: Partial<Task> = {}): Task {
  return {
    id: 1,
    project: { id: 1, name: 'Website', color: '#6366f1' },
    title: 'Write tests',
    description: null,
    status: 'todo',
    priority: 'medium',
    dueDate: null,
    position: 0,
    tags: [],
    completedAt: null,
    createdAt: '2026-01-01T10:00:00+00:00',
    updatedAt: '2026-01-01T10:00:00+00:00',
    overdue: false,
    ...overrides,
  }
}
