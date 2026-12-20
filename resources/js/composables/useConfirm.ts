import { reactive } from 'vue'

export interface ConfirmOptions {
  title: string
  /** Say exactly what will change, e.g. "Mark 42 students of Class 5-A as promoted to Class 6-A?" */
  description?: string
  confirmLabel?: string
  cancelLabel?: string
  danger?: boolean
}

interface ConfirmState extends ConfirmOptions {
  open: boolean
  resolve: ((value: boolean) => void) | null
}

/** One shared dialog, shown by <ConfirmHost> in App.vue. */
export const confirmState = reactive<ConfirmState>({ open: false, title: '', resolve: null })

/** `if (await confirm({ title: 'Delete this voucher?', danger: true })) { … }` */
export function useConfirm() {
  return function confirm(options: ConfirmOptions): Promise<boolean> {
    confirmState.resolve?.(false)
    return new Promise((resolve) => {
      Object.assign(confirmState, {
        confirmLabel: undefined,
        cancelLabel: undefined,
        description: undefined,
        danger: false,
        ...options,
        open: true,
        resolve,
      })
    })
  }
}

export function settleConfirm(answer: boolean): void {
  const resolve = confirmState.resolve
  confirmState.open = false
  confirmState.resolve = null
  resolve?.(answer)
}
