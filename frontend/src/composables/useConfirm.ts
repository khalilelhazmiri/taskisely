import { reactive } from 'vue'

interface ConfirmOptions {
  title: string
  message: string
  confirmLabel?: string
  danger?: boolean
}

export const confirmState = reactive({
  open: false,
  title: '',
  message: '',
  confirmLabel: 'Confirm',
  danger: false,
  resolve: null as ((value: boolean) => void) | null,
})

/** Promise-based confirmation dialog: `if (await confirm({...})) { ... }`. */
export function useConfirm() {
  return (options: ConfirmOptions) =>
    new Promise<boolean>((resolve) => {
      Object.assign(confirmState, {
        open: true,
        confirmLabel: 'Confirm',
        danger: false,
        ...options,
        resolve,
      })
    })
}

export function settleConfirm(value: boolean) {
  confirmState.resolve?.(value)
  confirmState.open = false
  confirmState.resolve = null
}
