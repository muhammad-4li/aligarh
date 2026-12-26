<script setup lang="ts">
import { ImagePlus, Trash2 } from '@lucide/vue'
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Button } from '@/components/ui'
import { checkUpload, uploadHint, uploadLimit } from '@/lib/uploads'
import StudentAvatar from './StudentAvatar.vue'

/**
 * Choose, change or remove the student's photo. Nothing is sent until the form is saved:
 * `file` is the new picture, `remove` asks for the current one to be removed.
 */
const props = defineProps<{ name: string; currentUrl: string | null; error?: string }>()
const file = defineModel<File | null>('file', { default: null })
const remove = defineModel<boolean>('remove', { default: false })
const input = ref<HTMLInputElement | null>(null)
const localError = ref<string | null>(null)
const preview = ref<string | null>(null)

watch(file, (chosen) => {
  if (preview.value) URL.revokeObjectURL(preview.value)
  preview.value = chosen ? URL.createObjectURL(chosen) : null
})
onBeforeUnmount(() => preview.value && URL.revokeObjectURL(preview.value))

const shown = computed(() => preview.value ?? (remove.value ? null : props.currentUrl))

function onChoose(event: Event): void {
  const chosen = (event.target as HTMLInputElement).files?.[0]
  ;(event.target as HTMLInputElement).value = ''
  if (!chosen) return
  const problem = checkUpload(chosen, 'photo')
  if (problem) {
    localError.value = problem
    return
  }
  localError.value = null
  file.value = chosen
  remove.value = false
}

function clear(): void {
  file.value = null
  remove.value = Boolean(props.currentUrl)
}
</script>

<template>
  <div class="flex items-center gap-4">
    <StudentAvatar :name="name || 'New student'" :photo-url="shown" class="size-20 text-xl" />
    <div class="grid gap-2">
      <div class="flex flex-wrap gap-2">
        <Button type="button" variant="outline" size="sm" @click="input?.click()">
          <ImagePlus aria-hidden="true" />{{ shown ? 'Change photo' : 'Add photo' }}
        </Button>
        <Button v-if="shown" type="button" variant="ghost" size="sm" @click="clear"><Trash2 aria-hidden="true" />Remove</Button>
      </div>
      <p class="text-xs text-muted-foreground">{{ uploadHint('photo') }}. Large photos are made smaller.</p>
      <p v-if="localError || error" class="text-xs font-medium text-danger" role="alert">{{ localError ?? error }}</p>
    </div>
    <input ref="input" type="file" :accept="uploadLimit('photo').types.join(',')" class="sr-only" aria-label="Student photo" @change="onChoose" />
  </div>
</template>
