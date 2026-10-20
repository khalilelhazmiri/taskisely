<script setup lang="ts">
import BaseModal from './BaseModal.vue'
import { confirmState, settleConfirm } from '@/composables/useConfirm'
</script>

<template>
  <BaseModal
    :open="confirmState.open"
    :title="confirmState.title"
    size="sm"
    @close="settleConfirm(false)"
  >
    <p class="text-sm text-slate-600 dark:text-slate-400">{{ confirmState.message }}</p>
    <template #footer>
      <button type="button" class="btn-secondary" @click="settleConfirm(false)">Cancel</button>
      <button
        type="button"
        :class="confirmState.danger ? 'btn-danger' : 'btn-primary'"
        @click="settleConfirm(true)"
      >
        {{ confirmState.confirmLabel }}
      </button>
    </template>
  </BaseModal>
</template>
