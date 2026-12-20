<script setup lang="ts">
import {
  BriefcaseBusiness, CalendarCheck, GraduationCap, HandCoins, LibraryBig, Package, Presentation,
  ReceiptText, RefreshCw, School, Store, TriangleAlert, UserCog, UserPlus, Users, Wallet,
} from '@lucide/vue'
import { computed, onMounted, ref } from 'vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, Skeleton } from '@/components/ui'
import { dayjs, formatDate } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { formatMoney } from '@/lib/money'
import { useAuthStore } from '@/stores/auth'
import { fetchDashboard } from '../api'
import AttendanceChart from '../components/AttendanceChart.vue'
import AttendanceTodayCard from '../components/AttendanceTodayCard.vue'
import ExpensesCard from '../components/ExpensesCard.vue'
import FeeChart from '../components/FeeChart.vue'
import NoticesCard from '../components/NoticesCard.vue'
import StatCard from '../components/StatCard.vue'
import type { DashboardData } from '../types'

const auth = useAuthStore()
const data = ref<DashboardData | null>(null)
const loading = ref(true)
const error = ref<ApiError | null>(null)

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    data.value = await fetchDashboard()
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)

const greeting = computed(() => {
  const hour = dayjs().hour()
  return hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening'
})

const subtitle = computed(() => {
  const parts = [dayjs().format('dddd, D MMMM YYYY')]
  if (auth.academicSession) parts.push(`Session ${auth.academicSession.title}`)
  return parts.join(' · ')
})

const quickActions = computed(() =>
  [
    { label: 'Mark attendance', href: '/app/attendance/students', icon: CalendarCheck, permission: 'student-attendance.index' },
    { label: 'Collect a fee', href: '/app/fees', icon: Wallet, permission: 'fee.index' },
    { label: 'Find a student', href: '/app/students', icon: GraduationCap, permission: 'students.index' },
    { label: 'Admission enquiry', href: '/app/enquiries', icon: UserPlus, permission: 'visitors.index' },
  ].filter((action) => auth.can(action.permission)),
)

const people = computed(() => {
  const counts = data.value?.counts
  const today = data.value?.attendance_today
  if (!counts) return []
  const capacity = counts.student_capacity ? `${counts.students.toLocaleString()} of ${counts.student_capacity.toLocaleString()} seats` : undefined
  return [
    { label: 'Students', value: counts.students.toLocaleString(), icon: GraduationCap, hint: today?.students.marked ? `${today.students.present} present today` : capacity, href: '/app/students' },
    { label: 'Teachers', value: counts.teachers.toLocaleString(), icon: Presentation, hint: today?.teachers.marked ? `${today.teachers.present} present today` : undefined, href: '/app/teachers' },
    { label: 'Employees', value: counts.employees.toLocaleString(), icon: BriefcaseBusiness, hint: today?.employees.marked ? `${today.employees.present} present today` : undefined, href: '/app/employees' },
    { label: 'Guardians', value: counts.guardians.toLocaleString(), icon: Users, href: '/app/guardians' },
  ]
})

const others = computed(() => {
  const counts = data.value?.counts
  if (!counts) return []
  return [
    { label: 'Classes', value: counts.classes, icon: School, href: '/app/classes' },
    { label: 'Users', value: counts.users, icon: UserCog, href: '/app/users' },
    { label: 'Library books', value: counts.books, icon: LibraryBig, href: '/app/library' },
    { label: 'Items', value: counts.items, icon: Package, href: '/app/items' },
    { label: 'Vendors', value: counts.vendors, icon: Store, href: '/app/vendors' },
    { label: 'Vouchers', value: counts.vouchers, icon: ReceiptText, href: '/app/vouchers' },
  ]
})

const nothingToShow = computed(
  () => data.value !== null && !data.value.counts && !data.value.fees && !data.value.attendance_trend && !data.value.expenses && !data.value.notices,
)
</script>

<template>
  <div class="grid gap-6">
    <PageHeader :title="`${greeting}, ${auth.user?.name ?? ''}`" :description="subtitle">
      <template #actions>
        <Button v-for="action in quickActions" :key="action.href" as="a" :href="action.href" variant="outline" size="sm">
          <component :is="action.icon" aria-hidden="true" />{{ action.label }}
        </Button>
      </template>
    </PageHeader>

    <!-- Loading -->
    <div v-if="loading && !data" class="grid gap-6" aria-busy="true" aria-label="Loading the dashboard">
      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <Skeleton v-for="n in 4" :key="n" class="h-24 rounded-lg" />
      </div>
      <div class="grid gap-6 lg:grid-cols-3">
        <Skeleton class="h-80 rounded-lg" />
        <Skeleton class="h-80 rounded-lg lg:col-span-2" />
      </div>
    </div>

    <!-- Failed -->
    <Card v-else-if="error && !data">
      <EmptyState :icon="TriangleAlert" title="The dashboard could not be loaded" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>

    <template v-else-if="data">
      <Card v-if="nothingToShow">
        <EmptyState
          :icon="School"
          title="Welcome"
          description="Your role does not include any dashboard figures. Use the menu, or press Ctrl + K to find a page."
        />
      </Card>

      <!-- Headline numbers -->
      <section v-if="data.counts || data.fees" aria-label="Today at a glance" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard v-for="card in people" :key="card.label" v-bind="card" />
        <template v-if="data.fees">
          <StatCard label="Fees collected today" :value="formatMoney(data.fees.collected_today)" :icon="Wallet" :hint="`${formatMoney(data.fees.collected_in_session)} this session`" href="/app/fees/reports" />
          <StatCard label="Fees outstanding" :value="formatMoney(data.fees.outstanding)" :icon="HandCoins" hint="On each student's latest invoice" href="/app/fees?filter.status=unpaid" />
        </template>
      </section>

      <div v-if="data.attendance_today || data.fees" class="grid gap-6 lg:grid-cols-3">
        <AttendanceTodayCard v-if="data.attendance_today" :attendance="data.attendance_today" />
        <FeeChart
          v-if="data.fees"
          :class="data.attendance_today ? 'lg:col-span-2' : 'lg:col-span-3'"
          :months="data.months"
          :collected="data.fees.collected"
          :billed="data.fees.billed"
          :total="data.fees.collected_in_session"
        />
      </div>

      <AttendanceChart v-if="data.attendance_trend" :months="data.months" :trend="data.attendance_trend" />

      <div v-if="data.expenses || data.notices" class="grid gap-6 lg:grid-cols-3">
        <ExpensesCard
          v-if="data.expenses"
          :class="data.notices ? 'lg:col-span-2' : 'lg:col-span-3'"
          :months="data.months"
          :by-type="data.expenses.by_type"
          :total="data.expenses.total"
        />
        <NoticesCard v-if="data.notices" :class="!data.expenses && 'lg:col-span-3'" :notices="data.notices" :today="data.date" />
      </div>

      <section v-if="others.length" aria-labelledby="school-records">
        <h2 id="school-records" class="mb-3 text-sm font-semibold text-muted-foreground">School records</h2>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
          <a
            v-for="item in others"
            :key="item.label"
            :href="item.href"
            class="flex items-center gap-3 rounded-lg border bg-card p-3 text-sm shadow-xs transition-shadow hover:shadow-md focus-visible:outline-2 focus-visible:outline-ring"
          >
            <component :is="item.icon" class="size-4 text-muted-foreground" aria-hidden="true" />
            <span class="min-w-0 flex-1 truncate text-muted-foreground">{{ item.label }}</span>
            <span class="font-semibold tabular-nums">{{ item.value.toLocaleString() }}</span>
          </a>
        </div>
      </section>

      <p class="text-xs text-muted-foreground">Figures for {{ formatDate(data.date) }}, in session {{ auth.academicSession?.title }}.</p>
    </template>
  </div>
</template>
