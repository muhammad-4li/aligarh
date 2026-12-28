<script setup lang="ts">
import { BookOpen, CalendarClock, GraduationCap, KeyRound } from '@lucide/vue'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import ContactActions from '@/components/app/ContactActions.vue'
import { Badge, Card } from '@/components/ui'
import { formatPhone } from '@/lib/contact'
import { formatDate } from '@/lib/dates'
import StudentAvatar from '@/modules/students/components/StudentAvatar.vue'
import { useAuthStore } from '@/stores/auth'
import { staffKinds, type StaffKind } from '../kinds'
import type { StaffMember } from '../types'
import StaffActions from './StaffActions.vue'

/** A teacher or employee at a glance: photo, job, how to reach them and, for teachers, what they teach. */
const props = defineProps<{ person: StaffMember; kind: StaffKind }>()
const auth = useAuthStore()
const p = computed(() => staffKinds[props.kind].permission)
const job = computed(() => (props.kind === 'teacher' ? props.person.subject : props.person.role) || (props.kind === 'teacher' ? 'Teacher' : 'Employee'))
</script>

<template>
  <Card class="flex flex-col">
    <div class="flex items-start gap-3 p-4">
      <StudentAvatar :name="person.name" :photo-url="person.photo_url" class="size-14" />
      <div class="min-w-0 flex-1">
        <RouterLink v-if="auth.can(`${p}.profile`)" :to="{ name: kind, params: { id: person.id } }" class="block truncate font-medium hover:underline">{{ person.name }}</RouterLink>
        <p v-else class="truncate font-medium">{{ person.name }}</p>
        <p class="truncate text-sm text-muted-foreground">{{ job }}</p>
        <div class="mt-1 flex flex-wrap gap-1">
          <Badge v-if="person.has_login" :tone="person.login_active === false ? 'warning' : 'success'" :title="person.login_active === false ? 'Their sign-in is switched off' : 'Can sign in to the app'"><KeyRound aria-hidden="true" />{{ person.login_active === false ? 'Sign-in off' : 'Signs in' }}</Badge>
          <Badge v-for="section in person.class_teacher_of ?? []" :key="section" tone="accent">Class teacher {{ section }}</Badge>
        </div>
      </div>
      <StaffActions :person="person" :kind="kind" />
    </div>

    <dl class="grid grid-cols-2 gap-x-3 gap-y-2 border-t px-4 py-3 text-sm">
      <div class="col-span-2 flex items-center justify-between gap-2">
        <div class="min-w-0">
          <dt class="text-xs text-muted-foreground">Phone</dt>
          <dd class="truncate tabular-nums">{{ formatPhone(person.phone) || '–' }}</dd>
        </div>
        <ContactActions :name="person.name" :phone="person.phone" :email="person.email" />
      </div>
      <div v-if="person.email" class="col-span-2 min-w-0">
        <dt class="text-xs text-muted-foreground">Email</dt>
        <dd class="truncate">{{ person.email }}</dd>
      </div>
      <div class="min-w-0">
        <dt class="text-xs text-muted-foreground">Qualification</dt>
        <dd class="truncate" :title="person.qualification ?? undefined">{{ person.qualification || '–' }}</dd>
      </div>
      <div>
        <dt class="text-xs text-muted-foreground">Joined</dt>
        <dd>{{ formatDate(person.date_of_joining) || '–' }}</dd>
      </div>
    </dl>

    <div v-if="kind === 'teacher'" class="mt-auto grid grid-cols-3 divide-x border-t text-center">
      <div class="px-2 py-2.5">
        <p class="flex items-center justify-center gap-1 text-lg font-semibold tabular-nums"><BookOpen class="size-4 text-muted-foreground" aria-hidden="true" />{{ person.subjects_count ?? 0 }}</p>
        <p class="text-xs text-muted-foreground">Subjects</p>
      </div>
      <div class="px-2 py-2.5">
        <p class="flex items-center justify-center gap-1 text-lg font-semibold tabular-nums"><CalendarClock class="size-4 text-muted-foreground" aria-hidden="true" />{{ person.periods_count ?? 0 }}</p>
        <p class="text-xs text-muted-foreground">Periods a week</p>
      </div>
      <div class="px-2 py-2.5">
        <p class="flex items-center justify-center gap-1 text-lg font-semibold tabular-nums"><GraduationCap class="size-4 text-muted-foreground" aria-hidden="true" />{{ person.class_teacher_of?.length ?? 0 }}</p>
        <p class="text-xs text-muted-foreground">Class teacher</p>
      </div>
    </div>
  </Card>
</template>
