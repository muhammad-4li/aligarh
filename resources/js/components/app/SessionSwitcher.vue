<script setup lang="ts">
import { CalendarRange, Check, ChevronDown, Loader2 } from '@lucide/vue'
import { DropdownMenuContent, DropdownMenuItem, DropdownMenuPortal, DropdownMenuRoot, DropdownMenuTrigger } from 'reka-ui'
import { computed, ref } from 'vue'
import { toast } from 'vue-sonner'
import { dayjs, formatDate } from '@/lib/dates'
import { toApiError } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'
import type { AcademicSession } from '@/types/api'

/**
 * The academic session the user works in (fees, results and attendance follow it).
 * Switching reloads the data on screen.
 *
 * The topbar puts `class="hidden sm:flex"` on this component. It goes on the wrapper, not on the
 * menu: falling through to the menu panel made the list a row of narrow columns.
 */
defineOptions({ inheritAttrs: false })

const auth = useAuthStore()
const switching = ref<number | null>(null)
/** Same rule as the legacy screens: switching needs "user-settings.change.session". */
const canSwitch = computed(() => auth.can('user-settings.change.session') && auth.academicSessions.length > 1)

/** Newest first, so this year is at the top. */
const sessions = computed(() =>
  [...auth.academicSessions].sort((a, b) => (b.start ?? '').localeCompare(a.start ?? '') || b.id - a.id),
)

/** The session whose dates include today, so "this year" is easy to find. */
function isThisYear(session: AcademicSession): boolean {
  if (!session.start || !session.end) return false
  const today = dayjs().format('YYYY-MM-DD')
  return session.start <= today && today <= session.end
}

function range(session: AcademicSession): string {
  const start = formatDate(session.start)
  const end = formatDate(session.end)
  return start && end ? `${start} to ${end}` : start || end
}

async function choose(id: number): Promise<void> {
  if (id === auth.academicSession?.id || switching.value !== null) return
  switching.value = id
  try {
    await auth.switchAcademicSession(id)
    toast.success(`Now working in ${auth.academicSession?.title}.`)
    // Everything on screen belongs to the old session; start clean.
    window.location.reload()
  } catch (error) {
    toast.error(toApiError(error).message)
    switching.value = null
  }
}
</script>

<template>
  <div v-if="auth.academicSession" v-bind="$attrs">
    <DropdownMenuRoot :modal="false">
      <DropdownMenuTrigger as-child>
        <button
          type="button"
          class="group flex h-9 items-center gap-2 rounded-md border bg-card px-3 text-sm shadow-xs hover:bg-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring disabled:cursor-default disabled:hover:bg-card"
          :disabled="!canSwitch || switching !== null"
          :aria-label="canSwitch ? `Academic session ${auth.academicSession.title}. Change session` : `Academic session ${auth.academicSession.title}`"
        >
          <CalendarRange class="size-4 text-primary" aria-hidden="true" />
          <span class="hidden text-muted-foreground md:inline">Session</span>
          <span class="font-semibold tabular-nums">{{ auth.academicSession.title }}</span>
          <ChevronDown v-if="canSwitch" class="size-4 text-muted-foreground transition-transform group-data-[state=open]:rotate-180" aria-hidden="true" />
        </button>
      </DropdownMenuTrigger>

      <DropdownMenuPortal>
        <DropdownMenuContent
          align="start"
          :side-offset="6"
          class="z-50 w-80 max-w-[calc(100vw-1rem)] overflow-hidden rounded-xl border bg-popover text-popover-foreground shadow-lg data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95"
        >
          <div class="border-b px-4 py-3">
            <p class="text-sm font-semibold">Academic session</p>
            <p class="mt-0.5 text-xs text-muted-foreground">Fees, attendance and results follow the session you work in.</p>
          </div>

          <div class="grid max-h-80 gap-0.5 overflow-y-auto p-1.5">
            <DropdownMenuItem
              v-for="session in sessions"
              :key="session.id"
              :text-value="session.title"
              :data-current="session.id === auth.academicSession.id ? 'true' : undefined"
              :aria-current="session.id === auth.academicSession.id ? 'true' : undefined"
              class="group/item flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 outline-none select-none data-[current]:bg-primary/10 data-[highlighted]:bg-muted"
              @select="choose(session.id)"
            >
              <span
                class="flex size-5 shrink-0 items-center justify-center rounded-full border-2 border-border group-data-[current]/item:border-primary group-data-[current]/item:bg-primary"
                aria-hidden="true"
              >
                <Loader2 v-if="switching === session.id" class="size-3 animate-spin text-primary" />
                <Check v-else-if="session.id === auth.academicSession.id" class="size-3 text-primary-foreground" :stroke-width="3" />
              </span>
              <span class="grid min-w-0 flex-1 gap-0.5">
                <span class="flex items-center gap-2">
                  <span class="text-sm font-semibold tabular-nums">{{ session.title }}</span>
                  <span v-if="isThisYear(session)" class="rounded-full bg-accent/25 px-1.5 py-px text-[11px] font-medium text-foreground">This year</span>
                </span>
                <span class="truncate text-xs text-muted-foreground tabular-nums">{{ range(session) }}</span>
              </span>
              <span v-if="session.id === auth.academicSession.id" class="shrink-0 text-xs font-medium text-primary">Working in</span>
            </DropdownMenuItem>
          </div>
        </DropdownMenuContent>
      </DropdownMenuPortal>
    </DropdownMenuRoot>
  </div>
</template>
