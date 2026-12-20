<script setup lang="ts">
import { CalendarRange, Check, ChevronDown } from '@lucide/vue'
import { computed, ref } from 'vue'
import { toast } from 'vue-sonner'
import { DropdownMenu, DropdownMenuItem, DropdownMenuLabel } from '@/components/ui'
import { formatDate } from '@/lib/dates'
import { toApiError } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'

/**
 * The academic session the user works in (fees, results and attendance follow it).
 * Switching reloads the data on screen.
 */
const auth = useAuthStore()
const switching = ref(false)
/** Same rule as the legacy screens: switching needs "user-settings.change.session". */
const canSwitch = computed(() => auth.can('user-settings.change.session') && auth.academicSessions.length > 1)

async function choose(id: number): Promise<void> {
  if (id === auth.academicSession?.id || switching.value) return
  switching.value = true
  try {
    await auth.switchAcademicSession(id)
    toast.success(`Now working in ${auth.academicSession?.title}.`)
    // Everything on screen belongs to the old session; start clean.
    window.location.reload()
  } catch (error) {
    toast.error(toApiError(error).message)
  } finally {
    switching.value = false
  }
}
</script>

<template>
  <DropdownMenu v-if="auth.academicSession" align="start" class="w-64">
    <template #trigger>
      <button
        type="button"
        class="flex h-9 items-center gap-2 rounded-md border bg-card px-3 text-sm shadow-xs hover:bg-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring disabled:opacity-60"
        :disabled="!canSwitch || switching"
        :aria-label="canSwitch ? `Academic session ${auth.academicSession.title}. Change session` : `Academic session ${auth.academicSession.title}`"
      >
        <CalendarRange class="size-4 text-primary" aria-hidden="true" />
        <span class="font-medium">{{ auth.academicSession.title }}</span>
        <ChevronDown v-if="canSwitch" class="size-4 text-muted-foreground" aria-hidden="true" />
      </button>
    </template>

    <DropdownMenuLabel>Work in session</DropdownMenuLabel>
    <DropdownMenuItem v-for="session in auth.academicSessions" :key="session.id" @select="choose(session.id)">
      <div class="grid flex-1">
        <span class="font-medium">{{ session.title }}</span>
        <span class="text-xs text-muted-foreground">{{ formatDate(session.start) }} – {{ formatDate(session.end) }}</span>
      </div>
      <Check v-if="session.id === auth.academicSession.id" class="!text-primary" aria-label="Current" />
    </DropdownMenuItem>
  </DropdownMenu>
</template>
