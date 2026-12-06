<script setup lang="ts">
import { RouterLink } from 'vue-router'
</script>

<template>
  <div class="flex min-h-screen flex-col items-center justify-center px-6 text-center">
    <p class="text-sm font-semibold text-brand-600">404</p>
    <h1 class="mt-2 text-3xl font-semibold tracking-tight">Page not found</h1>
    <p class="mt-2 text-slate-500">The page you are looking for does not exist or was moved.</p>
    <RouterLink to="/" class="btn-primary mt-6">Back to the dashboard</RouterLink>
  </div>
</template>
