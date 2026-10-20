<script setup lang="ts">
import { CircleAlert, CircleCheck, Info, X } from 'lucide-vue-next'
import { useToastStore } from '@/stores/toast'

const toast = useToastStore()
const icons = { success: CircleCheck, error: CircleAlert, info: Info }
const colors = { success: 'text-emerald-500', error: 'text-rose-500', info: 'text-brand-500' }
</script>

<template>
  <div
    class="pointer-events-none fixed right-4 bottom-4 z-50 flex w-80 flex-col gap-2"
    aria-live="polite"
  >
    <TransitionGroup
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="translate-y-2 opacity-0"
      leave-active-class="transition duration-150 ease-in"
      leave-to-class="opacity-0"
    >
      <div
        v-for="t in toast.toasts"
        :key="t.id"
        class="card pointer-events-auto flex items-start gap-3 p-3 text-sm shadow-lg"
        :role="t.type === 'error' ? 'alert' : 'status'"
      >
        <component :is="icons[t.type]" :class="['mt-0.5 size-4 shrink-0', colors[t.type]]" />
        <p class="flex-1">{{ t.message }}</p>
        <button
          type="button"
          class="text-slate-400 hover:text-slate-600"
          aria-label="Dismiss"
          @click="toast.dismiss(t.id)"
        >
          <X class="size-4" />
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>
