<script setup lang="ts">
import { computed } from 'vue'
import { KeyRound, LayoutTemplate, LogOut } from '@lucide/vue'
import { useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { Avatar, DropdownMenu, DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator } from '@/components/ui'
import { useAuthStore } from '@/stores/auth'
import ThemeMenuItems from './ThemeMenuItems.vue'

const auth = useAuthStore()
const router = useRouter()

async function signOut(): Promise<void> {
  await auth.logout().catch(() => undefined)
  toast.success('You are signed out.')
  await router.push({ name: 'login' })
}
/** The person's own name when the sign-in belongs to a teacher or employee, else the sign-in name. */
const displayName = computed(() => auth.user?.full_name || auth.user?.name || '')
</script>

<template>
  <DropdownMenu v-if="auth.user" class="w-60">
    <template #trigger>
      <button
        type="button"
        class="flex items-center gap-2 rounded-full p-0.5 pr-2 hover:bg-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
        aria-label="Your account"
      >
        <Avatar :name="displayName" :src="auth.user.photo_url" class="size-8" />
        <span class="hidden max-w-32 truncate text-sm font-medium md:block">{{ displayName }}</span>
      </button>
    </template>

    <div class="px-2 py-2">
      <p class="truncate text-sm font-medium">{{ displayName }}</p>
      <p class="truncate text-xs text-muted-foreground">{{ auth.user.full_name && auth.user.full_name !== auth.user.name ? `${auth.user.name} · ${auth.user.email}` : auth.user.email }}</p>
    </div>
    <DropdownMenuSeparator />
    <DropdownMenuItem as-child>
      <RouterLink :to="{ name: 'account' }"><KeyRound aria-hidden="true" />My account and password</RouterLink>
    </DropdownMenuItem>
    <DropdownMenuItem as-child>
      <a href="/dashboard"><LayoutTemplate aria-hidden="true" />Open the classic screens</a>
    </DropdownMenuItem>
    <DropdownMenuSeparator />
    <DropdownMenuLabel>Theme</DropdownMenuLabel>
    <ThemeMenuItems />
    <DropdownMenuSeparator />
    <DropdownMenuItem danger @select="signOut"><LogOut aria-hidden="true" />Sign out</DropdownMenuItem>
  </DropdownMenu>
</template>
