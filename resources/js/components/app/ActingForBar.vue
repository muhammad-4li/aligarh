<script setup lang="ts">
import { Undo2, UserRoundCog } from '@lucide/vue'
import { ref } from 'vue'
import { toast } from 'vue-sonner'
import { Button } from '@/components/ui'
import { toApiError } from '@/lib/errors'
import { backToMyAccount } from '@/modules/admin/api'
import { useAuthStore } from '@/stores/auth'

/** Shown while someone with "log in as" is working as another user (D36). */
const auth = useAuthStore()
const busy = ref(false)
async function goBack(): Promise<void> {
  busy.value = true
  try {
    await backToMyAccount()
    window.location.assign('/app/users')
  } catch (failure) {
    toast.error(toApiError(failure).message)
    busy.value = false
  }
}
</script>

<template>
  <div v-if="auth.me?.acting_for" role="status" class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1 bg-gold-100 px-4 py-2 text-sm text-gold-900 dark:bg-gold-500/20 dark:text-gold-200 print:hidden">
    <UserRoundCog class="size-4 shrink-0" aria-hidden="true" />
    <span>You are working as <strong>{{ auth.user?.name }}</strong>, logged in by {{ auth.me.acting_for.name }}.</span>
    <Button size="sm" variant="outline" class="h-7" :loading="busy" @click="goBack"><Undo2 aria-hidden="true" />Back to my account</Button>
  </div>
</template>
