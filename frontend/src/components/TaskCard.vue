<script setup lang="ts">
import { AlignLeft } from 'lucide-vue-next'
import type { Task } from '@/api'
import PriorityBadge from './ui/PriorityBadge.vue'
import DueDate from './ui/DueDate.vue'

defineProps<{ task: Task; showProject?: boolean }>()
defineEmits<{ open: [task: Task] }>()
</script>

<template>
  <article
    class="group card cursor-pointer p-3 transition hover:border-brand-300 hover:shadow-md dark:hover:border-brand-500/50"
    tabindex="0"
    :aria-label="task.title"
    @click="$emit('open', task)"
    @keydown.enter="$emit('open', task)"
  >
    <div
      v-if="showProject"
      class="mb-1.5 flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400"
    >
      <span class="size-2 rounded-full" :style="{ backgroundColor: task.project.color }" />
      {{ task.project.name }}
    </div>
    <h4
      :class="[
        'text-sm leading-snug font-medium',
        task.status === 'done' && 'text-slate-400 line-through dark:text-slate-500',
      ]"
    >
      {{ task.title }}
    </h4>
    <div v-if="task.tags.length" class="mt-2 flex flex-wrap gap-1">
      <span
        v-for="tag in task.tags"
        :key="tag"
        class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-600 dark:bg-slate-800 dark:text-slate-400"
      >
        #{{ tag }}
      </span>
    </div>
    <footer class="mt-2.5 flex items-center gap-2">
      <PriorityBadge :priority="task.priority" />
      <DueDate v-if="task.dueDate" :date="task.dueDate" :done="task.status === 'done'" />
      <AlignLeft
        v-if="task.description"
        class="ml-auto size-3.5 text-slate-400"
        aria-label="Has description"
      />
    </footer>
  </article>
</template>
