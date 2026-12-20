<script setup lang="ts">
import { Pencil, Plus, RefreshCw, School, TriangleAlert, Users } from '@lucide/vue'
import { onMounted, ref } from 'vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Badge, Button, Card, Skeleton } from '@/components/ui'
import { toApiError, type ApiError } from '@/lib/errors'
import { refreshClassOptions } from '@/lib/lookups/classes'
import { useAuthStore } from '@/stores/auth'
import { listClasses } from '../api'
import ClassFormDialog from '../components/ClassFormDialog.vue'
import SectionFormDialog from '../components/SectionFormDialog.vue'
import type { SchoolClass, SectionDetail } from '../types'

const auth = useAuthStore()
const classes = ref<SchoolClass[]>([])
const loading = ref(true)
const error = ref<ApiError | null>(null)

const classOpen = ref(false)
const editingClass = ref<SchoolClass | null>(null)
const sectionOpen = ref(false)
const editingSection = ref<SectionDetail | null>(null)
const sectionClassId = ref<number | null>(null)

async function load(): Promise<void> {
  loading.value = classes.value.length === 0
  error.value = null
  try {
    classes.value = await listClasses()
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)

function openClass(item: SchoolClass | null): void {
  editingClass.value = item
  classOpen.value = true
}
function openSection(classId: number, section: SectionDetail | null): void {
  sectionClassId.value = classId
  editingSection.value = section
  sectionOpen.value = true
}
async function onSaved(): Promise<void> {
  await Promise.all([load(), refreshClassOptions().catch(() => undefined)])
}

/** How full a section is, for the bar under it. */
function fill(section: SectionDetail): { percent: number; tone: string; label: string } {
  if (!section.capacity) return { percent: 0, tone: '', label: `${section.studying} studying, no seat limit` }
  const percent = Math.min(100, Math.round((section.studying / section.capacity) * 100))
  const tone = section.studying > section.capacity ? 'bg-danger' : percent >= 90 ? 'bg-warning' : 'bg-success'
  return { percent, tone, label: `${section.studying} of ${section.capacity} seats taken` }
}
</script>

<template>
  <div>
    <PageHeader title="Classes and sections" description="The school's classes in order, with their sections, teachers and seats.">
      <template #actions>
        <Button v-if="auth.can('manage-classes.add')" @click="openClass(null)"><Plus aria-hidden="true" />Add a class</Button>
      </template>
    </PageHeader>

    <div v-if="loading" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3" aria-busy="true" aria-label="Loading classes">
      <Skeleton v-for="n in 6" :key="n" class="h-48 rounded-lg" />
    </div>

    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The classes could not be loaded" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>

    <Card v-else-if="classes.length === 0">
      <EmptyState :icon="School" title="No classes yet" description="Add the school's classes, from Prep upwards. Each gets a Section A.">
        <Button v-if="auth.can('manage-classes.add')" @click="openClass(null)"><Plus aria-hidden="true" />Add a class</Button>
      </EmptyState>
    </Card>

    <div v-else class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
      <Card v-for="item in classes" :key="item.id" class="flex flex-col">
        <div class="flex items-start justify-between gap-2 border-b p-4">
          <div class="min-w-0">
            <h2 class="truncate text-lg font-semibold">{{ item.name }}</h2>
            <p class="text-sm text-muted-foreground">
              GR prefix {{ item.gr_prefix }} · {{ item.teacher ? item.teacher.name : 'No class teacher' }}
            </p>
          </div>
          <Button v-if="auth.can('manage-classes.edit')" variant="ghost" size="icon-sm" :aria-label="`Edit ${item.name}`" @click="openClass(item)"><Pencil aria-hidden="true" /></Button>
        </div>
        <div class="flex gap-4 px-4 pt-3 text-sm">
          <span class="inline-flex items-center gap-1.5"><Users class="size-4 text-muted-foreground" aria-hidden="true" />{{ item.studying }} studying</span>
          <span class="text-muted-foreground">{{ item.subjects }} {{ item.subjects === 1 ? 'subject' : 'subjects' }}</span>
        </div>
        <ul class="grid flex-1 content-start gap-3 p-4">
          <li v-for="section in item.sections" :key="section.id" class="rounded-md border p-3">
            <div class="flex items-center justify-between gap-2">
              <div class="min-w-0">
                <p class="truncate text-sm font-medium">{{ section.name }} <Badge class="ml-1">{{ section.nick_name }}</Badge></p>
                <p class="truncate text-xs text-muted-foreground">{{ section.teacher?.name ?? 'No section teacher' }}</p>
              </div>
              <Button v-if="auth.can('manage-sections.edit')" variant="ghost" size="icon-sm" :aria-label="`Edit ${item.name} ${section.name}`" @click="openSection(item.id, section)"><Pencil aria-hidden="true" /></Button>
            </div>
            <div class="mt-2">
              <div v-if="section.capacity" class="h-1.5 overflow-hidden rounded-full bg-muted" role="progressbar" :aria-valuenow="section.studying" :aria-valuemax="section.capacity" :aria-label="fill(section).label">
                <div class="h-full rounded-full" :class="fill(section).tone" :style="{ width: `${fill(section).percent}%` }" />
              </div>
              <p class="mt-1 text-xs text-muted-foreground">{{ fill(section).label }}</p>
            </div>
          </li>
          <li v-if="auth.can('manage-sections.add')">
            <Button variant="ghost" size="sm" class="-ml-2" @click="openSection(item.id, null)"><Plus aria-hidden="true" />Add a section</Button>
          </li>
        </ul>
      </Card>
    </div>

    <ClassFormDialog v-model:open="classOpen" :school-class="editingClass" @saved="onSaved" />
    <SectionFormDialog v-model:open="sectionOpen" :classes="classes" :class-id="sectionClassId" :section="editingSection" @saved="onSaved" />
  </div>
</template>
