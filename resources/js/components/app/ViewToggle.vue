<script setup lang="ts">
import { LayoutGrid, Rows3 } from '@lucide/vue'
import Button from '@/components/ui/Button.vue'

/** Table or cards for a list; the choice is kept per list by the page (useLocalStorage). */
withDefaults(defineProps<{ cardsLabel?: string }>(), { cardsLabel: 'Cards' })
const model = defineModel<'table' | 'cards'>({ default: 'table' })
</script>

<template>
  <div class="flex rounded-md border bg-card p-0.5" role="group" aria-label="Layout">
    <Button title="Table" variant="ghost" size="icon-sm" :aria-pressed="model === 'table'" :class="model === 'table' && 'bg-muted'" aria-label="Show as a table" @click="model = 'table'"><Rows3 aria-hidden="true" /></Button>
    <Button :title="cardsLabel" variant="ghost" size="icon-sm" :aria-pressed="model === 'cards'" :class="model === 'cards' && 'bg-muted'" aria-label="Show as cards" @click="model = 'cards'"><LayoutGrid aria-hidden="true" /></Button>
  </div>
</template>
