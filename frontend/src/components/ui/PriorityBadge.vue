<script setup lang="ts">
import { computed } from 'vue'
import type { TaskPriority } from '@/api'

const props = defineProps<{ priority: TaskPriority }>()

const styles: Record<TaskPriority, string> = {
  urgent: 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-500/10 dark:text-rose-400',
  high: 'bg-orange-50 text-orange-700 ring-orange-600/20 dark:bg-orange-500/10 dark:text-orange-400',
  medium: 'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-500/10 dark:text-sky-400',
  low: 'bg-slate-100 text-slate-600 ring-slate-500/20 dark:bg-slate-500/10 dark:text-slate-400',
}

const label = computed(() => props.priority.charAt(0).toUpperCase() + props.priority.slice(1))
</script>

<template>
  <span
    :class="[
      'inline-flex items-center rounded-md px-1.5 py-0.5 text-xs font-medium ring-1 ring-inset',
      styles[priority],
    ]"
  >
    {{ label }}
  </span>
</template>
