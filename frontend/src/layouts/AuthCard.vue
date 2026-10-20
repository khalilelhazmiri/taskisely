<script setup lang="ts">
defineProps<{ title: string; subtitle: string }>()
</script>

<template>
  <div class="flex min-h-screen">
    <div class="flex flex-1 flex-col justify-center px-6 py-12 sm:px-12">
      <div class="mx-auto w-full max-w-sm">
        <div class="mb-8 flex items-center gap-2.5">
          <img src="/favicon.svg" alt="" class="size-9" />
          <span class="text-xl font-semibold tracking-tight">Taskisely</span>
        </div>
        <h1 class="text-2xl font-semibold tracking-tight">{{ title }}</h1>
        <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">{{ subtitle }}</p>
        <div class="mt-8">
          <slot />
        </div>
      </div>
    </div>
    <div class="relative hidden flex-1 overflow-hidden bg-brand-600 lg:block">
      <div
        class="absolute inset-0 bg-[radial-gradient(circle_at_30%_20%,rgba(255,255,255,0.18),transparent_45%),radial-gradient(circle_at_80%_80%,rgba(236,72,153,0.35),transparent_40%)]"
      />
      <div class="relative flex h-full flex-col justify-center px-16 text-white">
        <p class="text-3xl leading-tight font-semibold">Plan the work.<br />Ship the work.</p>
        <p class="mt-4 max-w-md text-brand-100">
          Projects, kanban boards, due dates and a dashboard that shows what actually moved this
          week.
        </p>
        <div class="mt-10 grid max-w-md grid-cols-3 gap-3">
          <div
            v-for="(col, i) in ['To do', 'Doing', 'Done']"
            :key="col"
            class="rounded-xl bg-white/10 p-3 backdrop-blur"
          >
            <p class="mb-2 text-xs font-medium text-brand-100">{{ col }}</p>
            <div v-for="n in 3 - i" :key="n" class="mb-1.5 h-6 rounded-md bg-white/20" />
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
