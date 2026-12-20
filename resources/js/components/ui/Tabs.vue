<script setup lang="ts">
import { TabsContent, TabsList, TabsRoot, TabsTrigger } from 'reka-ui'

/** Tabs with one slot per tab: <Tabs :tabs="[{ value: 'fees', label: 'Fees' }]"><template #fees>…</template></Tabs> */
defineProps<{ tabs: Array<{ value: string; label: string; disabled?: boolean }> }>()
const model = defineModel<string>()
</script>

<template>
  <TabsRoot v-model="model" :default-value="tabs[0]?.value" class="grid gap-4">
    <TabsList class="inline-flex w-full items-center gap-1 overflow-x-auto border-b">
      <TabsTrigger
        v-for="tab in tabs"
        :key="tab.value"
        :value="tab.value"
        :disabled="tab.disabled"
        class="-mb-px border-b-2 border-transparent px-3 py-2 text-sm font-medium whitespace-nowrap text-muted-foreground hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring disabled:opacity-50 data-[state=active]:border-primary data-[state=active]:text-foreground"
      >
        {{ tab.label }}
      </TabsTrigger>
    </TabsList>
    <TabsContent v-for="tab in tabs" :key="tab.value" :value="tab.value" class="focus-visible:outline-none">
      <slot :name="tab.value" />
    </TabsContent>
  </TabsRoot>
</template>
