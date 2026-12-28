<script setup lang="ts">
import { Save } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import FormField from '@/components/app/FormField.vue'
import { Button, Card, CardContent, CardHeader, ChoiceGroup, Select } from '@/components/ui'
import { DATE_FORMATS, DISPLAY_DATE, DISPLAY_TIME, TIME_FORMATS, dayjs } from '@/lib/dates'
import { toApiError } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'
import { saveDisplaySettings } from '../../api'
import type { DisplaySettings, SchoolSettings } from '../../types'

/** How dates and times read everywhere in the app, with a live example. */
const props = defineProps<{ display?: DisplaySettings; canSave: boolean }>()
const emit = defineEmits<{ saved: [settings: SchoolSettings]; dirty: [dirty: boolean] }>()
const auth = useAuthStore()

const initial = () => ({ date_format: props.display?.date_format ?? DISPLAY_DATE, time_format: props.display?.time_format ?? DISPLAY_TIME })
const form = ref<DisplaySettings>(initial())
const snapshot = ref(JSON.stringify(form.value))
watch(() => props.display, () => {
  form.value = initial()
  snapshot.value = JSON.stringify(form.value)
})
const dirty = computed(() => JSON.stringify(form.value) !== snapshot.value)
watch(dirty, (value) => emit('dirty', value), { immediate: true })

// One fixed moment, so every choice can be compared: 14 October 2025, 2:30 PM.
const sample = dayjs('2025-10-14T14:30:00')
const dateOptions = DATE_FORMATS.map((format) => ({ value: format, label: sample.format(format) }))
const timeOptions = TIME_FORMATS.map((format) => ({ value: format, label: format === 'HH:mm' ? `24-hour (${sample.format(format)})` : `12-hour (${sample.format(format)})` }))
const preview = computed(() => `${dayjs().format(form.value.date_format)}, ${dayjs().format(form.value.time_format)}`)

const saving = ref(false)
async function save(): Promise<void> {
  saving.value = true
  try {
    const settings = await saveDisplaySettings(form.value)
    // Dates already on screen switch over at once.
    if (auth.me) auth.me = { ...auth.me, school: { ...auth.me.school, ...form.value } }
    emit('saved', settings)
    toast.success('Dates and times now show the new way.')
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <Card>
    <CardHeader title="Dates and times" description="How dates and times read on every screen for everyone in the school." />
    <CardContent class="grid gap-5">
      <div class="grid gap-4 sm:grid-cols-2">
        <FormField v-slot="field" label="Date format">
          <Select v-bind="field" v-model="form.date_format" :options="dateOptions" :disabled="!canSave" />
        </FormField>
        <FormField v-slot="field" label="Time format">
          <ChoiceGroup v-bind="field" v-model="form.time_format" :options="timeOptions" :disabled="!canSave" />
        </FormField>
      </div>
      <p class="rounded-md border bg-muted/40 px-3 py-2 text-sm" role="status">
        Today reads as <span class="font-semibold tabular-nums">{{ preview }}</span>
      </p>
      <p class="text-xs text-muted-foreground">
        Date boxes you type into follow the browser's own settings. Printed fee vouchers and reports keep their usual layout.
      </p>
      <div v-if="canSave" class="flex justify-end">
        <Button :loading="saving" :disabled="!dirty" @click="save"><Save aria-hidden="true" />Save formats</Button>
      </div>
    </CardContent>
  </Card>
</template>
