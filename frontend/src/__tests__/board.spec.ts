import { describe, expect, it } from 'vitest'
import { groupByStatus, moveTask, toFullIndex } from '@/utils/board'
import { makeTask } from './fixtures'

const titles = (tasks: { title: string }[]) => tasks.map((t) => t.title)

describe('groupByStatus', () => {
  it('groups tasks per column ordered by position', () => {
    const columns = groupByStatus([
      makeTask({ id: 1, title: 'B', position: 1 }),
      makeTask({ id: 2, title: 'A', position: 0 }),
      makeTask({ id: 3, title: 'X', status: 'done' }),
    ])

    expect(titles(columns.todo)).toEqual(['A', 'B'])
    expect(titles(columns.done)).toEqual(['X'])
    expect(columns.in_progress).toEqual([])
    expect(columns.review).toEqual([])
  })
})

describe('moveTask', () => {
  const columns = groupByStatus([
    makeTask({ id: 1, title: 'A', position: 0 }),
    makeTask({ id: 2, title: 'B', position: 1 }),
    makeTask({ id: 3, title: 'C', position: 2 }),
    makeTask({ id: 4, title: 'X', status: 'in_progress', position: 0 }),
  ])

  it('reorders inside a column', () => {
    const next = moveTask(columns, 3, 'todo', 0)
    expect(titles(next.todo)).toEqual(['C', 'A', 'B'])
    expect(next.todo.map((t) => t.position)).toEqual([0, 1, 2])
  })

  it('moves across columns and renumbers both', () => {
    const next = moveTask(columns, 1, 'in_progress', 1)
    expect(titles(next.todo)).toEqual(['B', 'C'])
    expect(next.todo.map((t) => t.position)).toEqual([0, 1])
    expect(titles(next.in_progress)).toEqual(['X', 'A'])
    expect(next.in_progress[1]?.status).toBe('in_progress')
  })

  it('clamps out-of-range indexes and does not mutate the input', () => {
    const next = moveTask(columns, 1, 'done', 42)
    expect(titles(next.done)).toEqual(['A'])
    expect(titles(columns.todo)).toEqual(['A', 'B', 'C'])
  })
})

describe('toFullIndex', () => {
  const full = [1, 2, 3, 4, 5].map((id) => makeTask({ id, position: id - 1 }))
  const visible = [full[1]!, full[3]!] // ids 2 and 4 match the filter

  it('maps a visible index onto the full column', () => {
    expect(toFullIndex(full, visible, 0, 99)).toBe(1) // before id 2
    expect(toFullIndex(full, visible, 1, 99)).toBe(3) // before id 4
    expect(toFullIndex(full, visible, 2, 99)).toBe(4) // after the last visible card
  })

  it('ignores the dragged task', () => {
    expect(toFullIndex(full, visible, 0, 2)).toBe(2) // only id 4 visible, which sits at 2 once id 2 is removed
  })
})
