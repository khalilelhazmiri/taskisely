<script setup lang="ts">
import { computed } from 'vue'
import { CalendarDays } from 'lucide-vue-next'
import { daysFromToday, formatDue } from '@/utils/date'

const props = defineProps<{ date: string; done?: boolean }>()

const tone = computed(() => {
  if (props.done) return 'text-slate-400'
  const diff = daysFromToday(props.date)
  if (diff < 0) return 'text-rose-600 dark:text-rose-400 font-medium'
  if (diff === 0) return 'text-amber-600 dark:text-amber-400 font-medium'
  return 'text-slate-500 dark:text-slate-400'
})
</script>

<template>
  <span :class="['inline-flex items-center gap-1 text-xs', tone]" :title="date">
    <CalendarDays class="size-3.5" />
    {{ formatDue(date) }}
  </span>
</template>
