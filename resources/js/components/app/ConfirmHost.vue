<script setup lang="ts">
import {
  AlertDialogContent, AlertDialogDescription, AlertDialogOverlay, AlertDialogPortal, AlertDialogRoot, AlertDialogTitle,
} from 'reka-ui'
import { buttonVariants } from '@/components/ui'
import { confirmState, settleConfirm } from '@/composables/useConfirm'

/**
 * Escape and a click outside close the dialog as "no". The two buttons settle the answer themselves:
 * reka's AlertDialogAction closes the dialog before our click handler runs, which answered "no" first
 * and made every "Leave" / "Delete" do nothing.
 * It lies above the dialogs (z-50), which may ask a question too.
 */
function onOpenChange(open: boolean): void {
  if (!open) settleConfirm(false)
}
</script>

<template>
  <AlertDialogRoot :open="confirmState.open" @update:open="onOpenChange">
    <AlertDialogPortal>
      <AlertDialogOverlay class="fixed inset-0 z-[60] bg-navy-950/50 data-[state=open]:animate-in data-[state=open]:fade-in-0" />
      <AlertDialogContent class="fixed top-1/2 left-1/2 z-[60] grid w-[calc(100%-2rem)] max-w-md -translate-x-1/2 -translate-y-1/2 gap-4 rounded-xl border bg-popover p-6 shadow-xl data-[state=open]:animate-in data-[state=open]:zoom-in-95">
        <div class="grid gap-2">
          <AlertDialogTitle class="text-lg font-semibold">{{ confirmState.title }}</AlertDialogTitle>
          <AlertDialogDescription v-if="confirmState.description" class="text-sm text-muted-foreground">
            {{ confirmState.description }}
          </AlertDialogDescription>
        </div>
        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
          <button type="button" :class="buttonVariants({ variant: 'outline' })" @click="settleConfirm(false)">
            {{ confirmState.cancelLabel ?? 'Cancel' }}
          </button>
          <button type="button" :class="buttonVariants({ variant: confirmState.danger ? 'danger' : 'primary' })" @click="settleConfirm(true)">
            {{ confirmState.confirmLabel ?? 'Continue' }}
          </button>
        </div>
      </AlertDialogContent>
    </AlertDialogPortal>
  </AlertDialogRoot>
</template>
