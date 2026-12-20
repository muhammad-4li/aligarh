<script setup lang="ts">
import { MapPinOff } from '@lucide/vue'
import { RouterLink } from 'vue-router'
import EmptyState from '@/components/app/EmptyState.vue'
import { Button, Card } from '@/components/ui'
</script>

<template>
  <Card class="mx-auto mt-10 max-w-xl">
    <EmptyState :icon="MapPinOff" title="Page not found" description="The link may be old, or the page has moved. Use the menu or press Ctrl + K to find a page.">
      <Button as-child variant="outline"><RouterLink :to="{ name: 'dashboard' }">Go to the dashboard</RouterLink></Button>
    </EmptyState>
  </Card>
</template>
