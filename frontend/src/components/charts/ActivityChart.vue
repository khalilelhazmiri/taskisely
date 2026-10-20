<script setup lang="ts">
import { computed, ref } from 'vue'
import { parseDay } from '@/utils/date'

const props = defineProps<{ data: { date: string; completed: number }[] }>()

const HEIGHT = 140
const hovered = ref<number | null>(null)

const max = computed(() => Math.max(1, ...props.data.map((d) => d.completed)))
const total = computed(() => props.data.reduce((sum, d) => sum + d.completed, 0))

function label(date: string, style: 'short' | 'long' = 'short') {
  return parseDay(date).toLocaleDateString(
    undefined,
    style === 'short' ? { day: 'numeric' } : { weekday: 'short', month: 'short', day: 'numeric' },
  )
}
</script>

<template>
  <div>
    <p class="mb-4 text-sm text-slate-500 dark:text-slate-400">
      <span class="text-2xl font-semibold text-slate-900 dark:text-white">{{ total }}</span>
      tasks completed in the last {{ data.length }} days
    </p>
    <div
      class="relative flex items-end gap-1.5"
      :style="{ height: `${HEIGHT}px` }"
      role="img"
      :aria-label="`${total} tasks completed in the last ${data.length} days`"
    >
      <div
        v-for="(d, i) in data"
        :key="d.date"
        class="group relative flex h-full flex-1 flex-col items-center justify-end"
        @mouseenter="hovered = i"
        @mouseleave="hovered = null"
      >
        <div
          v-if="hovered === i"
          class="absolute -top-2 z-10 -translate-y-full rounded-md bg-slate-900 px-2 py-1 text-xs whitespace-nowrap text-white shadow dark:bg-slate-700"
        >
          {{ label(d.date, 'long') }}: <strong>{{ d.completed }}</strong>
        </div>
        <div
          class="w-full rounded-t-md transition-all duration-500"
          :class="
            d.completed ? 'bg-brand-500 group-hover:bg-brand-600' : 'bg-slate-200 dark:bg-slate-800'
          "
          :style="{ height: `${Math.max(4, (d.completed / max) * (HEIGHT - 24))}px` }"
        />
      </div>
    </div>
    <div class="mt-2 flex gap-1.5 text-center text-[10px] text-slate-400">
      <span v-for="(d, i) in data" :key="d.date" class="flex-1">{{
        i % 2 === 1 || i === data.length - 1 ? label(d.date) : ''
      }}</span>
    </div>
  </div>
</template>
