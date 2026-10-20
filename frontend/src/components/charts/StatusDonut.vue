<script setup lang="ts">
import { computed } from 'vue'
import { STATUSES, type TaskStatus } from '@/api'
import { STATUS_COLORS } from '@/utils/status'

const props = defineProps<{ counts: Record<TaskStatus, number> }>()

const RADIUS = 42
const CIRCUMFERENCE = 2 * Math.PI * RADIUS

const total = computed(() => Object.values(props.counts).reduce((a, b) => a + b, 0))

const segments = computed(() => {
  let offset = 0
  return STATUSES.map((s) => {
    const value = props.counts[s.value] ?? 0
    const length = total.value ? (value / total.value) * CIRCUMFERENCE : 0
    const segment = {
      ...s,
      value,
      color: STATUS_COLORS[s.value],
      dash: `${length} ${CIRCUMFERENCE - length}`,
      offset: -offset,
    }
    offset += length
    return segment
  })
})
</script>

<template>
  <div class="flex items-center gap-6">
    <svg
      viewBox="0 0 100 100"
      class="size-32 shrink-0 -rotate-90"
      role="img"
      :aria-label="`${total} tasks by status`"
    >
      <circle
        cx="50"
        cy="50"
        :r="RADIUS"
        fill="none"
        stroke-width="12"
        class="stroke-slate-100 dark:stroke-slate-800"
      />
      <circle
        v-for="s in segments"
        :key="s.value"
        cx="50"
        cy="50"
        :r="RADIUS"
        fill="none"
        stroke-width="12"
        :stroke="s.color"
        :stroke-dasharray="s.dash"
        :stroke-dashoffset="s.offset"
        class="transition-all duration-700"
      />
      <text
        x="50"
        y="50"
        text-anchor="middle"
        dominant-baseline="central"
        class="rotate-90 fill-slate-900 text-[18px] font-semibold dark:fill-white"
        transform-origin="50 50"
      >
        {{ total }}
      </text>
    </svg>
    <ul class="flex-1 space-y-2 text-sm">
      <li v-for="s in segments" :key="s.value" class="flex items-center gap-2">
        <span class="size-2.5 rounded-full" :style="{ backgroundColor: s.color }" />
        <span class="flex-1 text-slate-600 dark:text-slate-400">{{ s.label }}</span>
        <span class="font-medium tabular-nums">{{ s.value }}</span>
      </li>
    </ul>
  </div>
</template>
