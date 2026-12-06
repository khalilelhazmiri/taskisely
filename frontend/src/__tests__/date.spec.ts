import { describe, expect, it } from 'vitest'
import { daysFromToday, formatDue, parseDay, toDayString } from '@/utils/date'

const NOW = new Date(2026, 5, 15, 14, 30) // 15 June 2026, afternoon

describe('date utils', () => {
  it('parses Y-m-d as a local date', () => {
    const date = parseDay('2026-06-15')
    expect(date.getFullYear()).toBe(2026)
    expect(date.getMonth()).toBe(5)
    expect(date.getDate()).toBe(15)
    expect(toDayString(date)).toBe('2026-06-15')
  })

  it('counts days relative to today, ignoring the time of day', () => {
    expect(daysFromToday('2026-06-15', NOW)).toBe(0)
    expect(daysFromToday('2026-06-16', NOW)).toBe(1)
    expect(daysFromToday('2026-06-10', NOW)).toBe(-5)
  })

  it('formats due dates for humans', () => {
    expect(formatDue('2026-06-15', NOW)).toBe('Today')
    expect(formatDue('2026-06-16', NOW)).toBe('Tomorrow')
    expect(formatDue('2026-06-14', NOW)).toBe('Yesterday')
    expect(formatDue('2026-06-18', NOW)).toBe('In 3 days')
    expect(formatDue('2026-06-12', NOW)).toBe('3 days ago')
    expect(formatDue('2026-08-01', NOW)).not.toMatch(/days/)
  })
})
