<script setup lang="ts">
import {
  AlignCenter, AlignLeft, AlignRight, Bold, Italic, List, ListOrdered, Redo2, Underline, Undo2,
} from '@lucide/vue'
import { onMounted, ref, watch, type Component } from 'vue'
import { Button, Tooltip } from '@/components/ui'

/**
 * A small editor for formatted documents such as certificates. It edits the HTML in place, so tables
 * and styles made in the classic editor are kept. The server cleans the HTML when it is saved.
 */
const props = defineProps<{ label: string; readonly?: boolean }>()
const html = defineModel<string>({ default: '' })
const area = ref<HTMLDivElement | null>(null)

onMounted(() => {
  if (area.value) area.value.innerHTML = html.value
})
// Only replace the content when it changes from outside (a template is chosen), not while typing.
watch(html, (value) => {
  if (area.value && area.value.innerHTML !== value) area.value.innerHTML = value
})

function onInput(): void {
  html.value = area.value?.innerHTML ?? ''
}

function run(command: string): void {
  area.value?.focus()
  // execCommand is old but still the simplest way to format inside contenteditable.
  document.execCommand(command, false)
  onInput()
}

const tools: Array<{ command: string; label: string; icon: Component } | 'gap'> = [
  { command: 'bold', label: 'Bold', icon: Bold },
  { command: 'italic', label: 'Italic', icon: Italic },
  { command: 'underline', label: 'Underline', icon: Underline },
  'gap',
  { command: 'justifyLeft', label: 'Align left', icon: AlignLeft },
  { command: 'justifyCenter', label: 'Centre', icon: AlignCenter },
  { command: 'justifyRight', label: 'Align right', icon: AlignRight },
  'gap',
  { command: 'insertUnorderedList', label: 'Bulleted list', icon: List },
  { command: 'insertOrderedList', label: 'Numbered list', icon: ListOrdered },
  'gap',
  { command: 'undo', label: 'Undo', icon: Undo2 },
  { command: 'redo', label: 'Redo', icon: Redo2 },
]
</script>

<template>
  <div class="overflow-hidden rounded-lg border bg-card print:rounded-none print:border-0">
    <div v-if="!readonly" class="flex flex-wrap items-center gap-0.5 border-b bg-muted/40 p-1 print:hidden" role="toolbar" :aria-label="`${label} formatting`">
      <template v-for="(tool, index) in tools" :key="index">
        <span v-if="tool === 'gap'" class="mx-1 h-5 w-px bg-border" aria-hidden="true" />
        <Tooltip v-else :text="tool.label">
          <Button type="button" variant="ghost" size="icon-sm" :aria-label="tool.label" @mousedown.prevent @click="run(tool.command)">
            <component :is="tool.icon" aria-hidden="true" />
          </Button>
        </Tooltip>
      </template>
    </div>
    <div
      ref="area"
      class="document-page prose-sm max-h-[70vh] min-h-96 overflow-auto bg-white p-8 text-black outline-none focus-visible:ring-2 focus-visible:ring-ring print:max-h-none print:overflow-visible print:p-0"
      :contenteditable="!readonly"
      role="textbox"
      aria-multiline="true"
      :aria-label="props.label"
      :aria-readonly="readonly || undefined"
      @input="onInput"
    />
  </div>
</template>

<style scoped>
/* Certificates are printed on paper, so the page stays white in dark mode too. */
.document-page :deep(table) {
  border-collapse: collapse;
}
.document-page :deep(td),
.document-page :deep(th) {
  padding: 0.25rem;
  vertical-align: top;
}
.document-page :deep(ul) {
  list-style: disc;
  padding-left: 1.5rem;
}
.document-page :deep(ol) {
  list-style: decimal;
  padding-left: 1.5rem;
}
</style>
