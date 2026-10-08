import { STATUSES, type Task, type TaskStatus } from '@/api'

export type Columns = Record<TaskStatus, Task[]>

/** Groups tasks into kanban columns, each sorted by position. */
export function groupByStatus(tasks: Task[]): Columns {
  const columns = Object.fromEntries(STATUSES.map((s) => [s.value, [] as Task[]])) as Columns
  for (const task of tasks) columns[task.status].push(task)
  for (const column of Object.values(columns))
    column.sort((a, b) => a.position - b.position || a.id - b.id)
  return columns
}

/**
 * Moves a task locally (optimistic update) and renumbers positions, mirroring the API's behaviour.
 * Returns new column arrays; the input is not mutated.
 */
export function moveTask(
  columns: Columns,
  taskId: number,
  status: TaskStatus,
  index: number,
): Columns {
  const next = Object.fromEntries(
    Object.entries(columns).map(([key, list]) => [key, list.filter((t) => t.id !== taskId)]),
  ) as Columns
  const task = Object.values(columns)
    .flat()
    .find((t) => t.id === taskId)
  if (!task) return columns

  const target = next[status]
  const clamped = Math.max(0, Math.min(index, target.length))
  target.splice(clamped, 0, { ...task, status })

  for (const key of Object.keys(next) as TaskStatus[]) {
    next[key] = next[key].map((t, i) =>
      t.position === i && t.status === key ? t : { ...t, position: i, status: key },
    )
  }
  return next
}

/**
 * When the board is filtered, the drop index is relative to the visible cards.
 * This converts it to an index in the full column, so the API receives the real position.
 */
export function toFullIndex(
  full: Task[],
  visible: Task[],
  visibleIndex: number,
  draggedId: number,
): number {
  const fullWithoutDragged = full.filter((t) => t.id !== draggedId)
  const visibleWithoutDragged = visible.filter((t) => t.id !== draggedId)
  const anchor = visibleWithoutDragged[visibleIndex]
  if (anchor) return fullWithoutDragged.findIndex((t) => t.id === anchor.id)
  const last = visibleWithoutDragged[visibleWithoutDragged.length - 1]
  return last
    ? fullWithoutDragged.findIndex((t) => t.id === last.id) + 1
    : fullWithoutDragged.length
}
