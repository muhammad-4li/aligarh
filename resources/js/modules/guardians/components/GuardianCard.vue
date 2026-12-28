<script setup lang="ts">
import { MapPin } from '@lucide/vue'
import { RouterLink } from 'vue-router'
import ContactActions from '@/components/app/ContactActions.vue'
import { Avatar, Badge, Card } from '@/components/ui'
import { formatPhone } from '@/lib/contact'
import StudentAvatar from '@/modules/students/components/StudentAvatar.vue'
import { useAuthStore } from '@/stores/auth'
import type { GuardianListItem } from '../types'
import GuardianActions from './GuardianActions.vue'

/** A guardian at a glance: how to reach them, where they live and which children study here now. */
defineProps<{ guardian: GuardianListItem }>()
const auth = useAuthStore()
</script>

<template>
  <Card class="flex flex-col">
    <div class="flex items-start gap-3 p-4">
      <Avatar :name="guardian.name" class="size-12 text-base" />
      <div class="min-w-0 flex-1">
        <RouterLink v-if="auth.can('guardian.profile')" :to="{ name: 'guardian', params: { id: guardian.id } }" class="block truncate font-medium hover:underline">{{ guardian.name }}</RouterLink>
        <p v-else class="truncate font-medium">{{ guardian.name }}</p>
        <p class="truncate text-sm text-muted-foreground">{{ guardian.profession || 'Guardian' }}</p>
      </div>
      <GuardianActions :guardian="guardian" />
    </div>

    <dl class="grid gap-2 border-t px-4 py-3 text-sm">
      <div class="flex items-center justify-between gap-2">
        <div class="min-w-0">
          <dt class="text-xs text-muted-foreground">Phone</dt>
          <dd class="truncate tabular-nums">{{ formatPhone(guardian.phone) || '–' }}</dd>
        </div>
        <ContactActions :name="guardian.name" :phone="guardian.phone" :email="guardian.email" />
      </div>
      <div v-if="guardian.email" class="min-w-0">
        <dt class="text-xs text-muted-foreground">Email</dt>
        <dd class="truncate">{{ guardian.email }}</dd>
      </div>
      <div v-if="guardian.address" class="flex min-w-0 items-start gap-1.5 text-muted-foreground">
        <dt class="sr-only">Address</dt>
        <MapPin class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
        <dd class="line-clamp-2 text-xs">{{ guardian.address }}</dd>
      </div>
    </dl>

    <div class="mt-auto border-t px-4 py-3">
      <div class="mb-2 flex items-center justify-between">
        <p class="text-xs font-medium text-muted-foreground">Children studying</p>
        <Badge v-if="guardian.children > guardian.children_studying" tone="neutral">{{ guardian.children - guardian.children_studying }} left</Badge>
      </div>
      <ul v-if="guardian.studying?.length" class="grid gap-1.5">
        <li v-for="child in guardian.studying" :key="child.id" class="flex items-center gap-2">
          <StudentAvatar :name="child.name" :photo-url="child.photo_url" class="size-7 text-[11px]" />
          <RouterLink v-if="auth.can('students.profile')" :to="{ name: 'student', params: { id: child.id } }" class="min-w-0 flex-1 truncate text-sm hover:underline">{{ child.name }}</RouterLink>
          <span v-else class="min-w-0 flex-1 truncate text-sm">{{ child.name }}</span>
          <span class="shrink-0 text-xs text-muted-foreground">{{ child.class ?? '' }}</span>
        </li>
      </ul>
      <p v-else-if="guardian.children_studying" class="text-sm">{{ guardian.children_studying }} studying</p>
      <p v-else class="text-sm text-muted-foreground">{{ guardian.children ? 'None studying now' : 'No children yet' }}</p>
    </div>
  </Card>
</template>
