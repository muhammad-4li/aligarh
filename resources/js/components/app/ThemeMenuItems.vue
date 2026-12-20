<script setup lang="ts">
import { Monitor, Moon, Sun } from '@lucide/vue'
import { DropdownMenuRadioGroup, DropdownMenuRadioItem } from 'reka-ui'
import { useUiStore, type ThemeChoice } from '@/stores/ui'

const ui = useUiStore()
const choices: Array<{ value: ThemeChoice; label: string; icon: typeof Sun }> = [
  { value: 'light', label: 'Light', icon: Sun },
  { value: 'dark', label: 'Dark', icon: Moon },
  { value: 'auto', label: 'Same as device', icon: Monitor },
]
</script>

<template>
  <DropdownMenuRadioGroup v-model="ui.themeChoice">
    <DropdownMenuRadioItem
      v-for="choice in choices"
      :key="choice.value"
      :value="choice.value"
      class="relative flex cursor-default items-center gap-2 rounded-md px-2 py-1.5 text-sm outline-none select-none data-[highlighted]:bg-muted data-[state=checked]:font-medium [&_svg]:size-4 [&_svg]:text-muted-foreground"
    >
      <component :is="choice.icon" aria-hidden="true" />
      {{ choice.label }}
    </DropdownMenuRadioItem>
  </DropdownMenuRadioGroup>
</template>
