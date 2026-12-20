<script setup lang="ts">
import { ArrowRight, CalendarCheck, GraduationCap, UserPlus, Wallet } from '@lucide/vue'
import { computed } from 'vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Alert, Card } from '@/components/ui'
import { dayjs } from '@/lib/dates'
import { useAuthStore } from '@/stores/auth'

/** Placeholder until the dashboard is rebuilt in Phase 6.2: greeting and the daily jobs. */
const auth = useAuthStore()

const greeting = computed(() => {
  const hour = dayjs().hour()
  return hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening'
})

const quickActions = computed(() =>
  [
    { label: 'Mark student attendance', description: 'Today, by class', href: '/student-attendance', icon: CalendarCheck, permission: 'student-attendance.index' },
    { label: 'Collect a fee', description: 'Find a student and take payment', href: '/fee', icon: Wallet, permission: 'fee.index' },
    { label: 'Find a student', description: 'Profile, fees and results', href: '/students', icon: GraduationCap, permission: 'students.index' },
    { label: 'New admission enquiry', description: 'Record a visiting family', href: '/visitors', icon: UserPlus, permission: 'visitors.index' },
  ].filter((action) => auth.can(action.permission)),
)
</script>

<template>
  <div>
    <PageHeader
      :title="`${greeting}, ${auth.user?.name ?? ''}`"
      :description="`${dayjs().format('dddd, D MMMM YYYY')}${auth.academicSession ? ` · Session ${auth.academicSession.title}` : ''}`"
    />

    <Alert tone="info" title="The new screens are arriving part by part" class="mb-6">
      <p>Pages that are not rebuilt yet open in the classic screens, with the same sign-in. Nothing you do there changes.</p>
    </Alert>

    <section aria-labelledby="quick-actions">
      <h2 id="quick-actions" class="mb-3 text-sm font-semibold text-muted-foreground">Daily jobs</h2>
      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <Card v-for="action in quickActions" :key="action.href" class="group transition-shadow focus-within:ring-2 focus-within:ring-ring hover:shadow-md">
          <a :href="action.href" class="flex h-full flex-col gap-4 p-5 focus:outline-none">
            <span class="grid size-10 place-items-center rounded-lg bg-navy-50 text-primary dark:bg-navy-800/60">
              <component :is="action.icon" class="size-5" aria-hidden="true" />
            </span>
            <span class="grid gap-1">
              <span class="flex items-center gap-1 font-medium">
                {{ action.label }}
                <ArrowRight class="size-4 opacity-0 transition-opacity group-hover:opacity-100" aria-hidden="true" />
              </span>
              <span class="text-sm text-muted-foreground">{{ action.description }}</span>
            </span>
          </a>
        </Card>
      </div>
    </section>
  </div>
</template>
