<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { Plus, RefreshCw, ShieldCheck, TriangleAlert } from '@lucide/vue'
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, Skeleton } from '@/components/ui'
import { formatDate } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'
import { listRoles } from '../api'
import type { RoleSummary } from '../types'

/** Roles decide what each sign-in may see and do. */
useHead({ title: 'Roles' })
const auth = useAuthStore()
const roles = ref<RoleSummary[]>([])
const loading = ref(true)
const error = ref<ApiError | null>(null)
async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    roles.value = await listRoles()
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)
</script>

<template>
  <div>
    <PageHeader title="Roles" description="A role decides what the people who have it may see and do.">
      <template #actions>
        <Button v-if="auth.can('roles.create')" as-child><RouterLink :to="{ name: 'role-new' }"><Plus aria-hidden="true" />Add a role</RouterLink></Button>
      </template>
    </PageHeader>

    <div v-if="loading" class="grid gap-2"><Skeleton v-for="n in 3" :key="n" class="h-16 rounded-lg" /></div>
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The roles could not be loaded" :description="error.message"><Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button></EmptyState>
    </Card>
    <Card v-else-if="!roles.length"><EmptyState :icon="ShieldCheck" title="No roles yet" /></Card>
    <Card v-else>
      <ul class="divide-y">
        <li v-for="role in roles" :key="role.id">
          <RouterLink :to="{ name: 'role', params: { id: role.id } }" class="flex flex-wrap items-center gap-3 px-5 py-3 hover:bg-muted/50">
            <ShieldCheck class="size-5 text-muted-foreground" aria-hidden="true" />
            <span class="min-w-0 flex-1">
              <span class="block font-medium">{{ role.name }}</span>
              <span class="block text-xs text-muted-foreground">{{ role.permissions }} {{ role.permissions === 1 ? 'permission' : 'permissions' }}<template v-if="role.created_on"> · added {{ formatDate(role.created_on) }}</template></span>
            </span>
            <span class="text-sm text-muted-foreground">{{ role.users }} {{ role.users === 1 ? 'person' : 'people' }}</span>
          </RouterLink>
        </li>
      </ul>
    </Card>
  </div>
</template>
