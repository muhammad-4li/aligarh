<script setup lang="ts">
/** Lines to sign on, on paper only. */
defineProps<{ people: string[] }>()
</script>

<template>
  <div class="mt-8 hidden justify-between gap-10 print:flex print-keep">
    <p v-for="person in people" :key="person" class="flex-1 border-t border-foreground pt-1 text-center text-xs">{{ person }}</p>
  </div>
</template>
